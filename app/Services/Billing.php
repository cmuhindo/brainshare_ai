<?php

namespace App\Services;

use App\Models\Course;
use App\Models\LibraryBook;
use App\Models\Payment;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** Every sale goes through here: one record, one fulfilment, one earnings entry. */
class Billing
{
    /** Prices always come from the server, never from the request. */
    public function create(User $payer, User $beneficiary, string $kind, int $item): Payment
    {
        [$amount, $quantity, $itemId] = match ($kind) {
            'credits', 'school_credits' => $this->bundle($kind, $item, $payer),
            'course' => $this->priced(Course::whereNotNull('published_at')->findOrFail($item)->price, $item,
                Access::subscribed($beneficiary, $item)),
            'book' => $this->priced(($book = LibraryBook::whereNotNull('published_at')->findOrFail($item))->price, $item,
                Access::ownsBook($beneficiary, $book)),
            'pass' => [config('brainshare.pass.price'), config('brainshare.pass.days'), null],
            default => abort(422, 'Unknown item.'),
        };

        return Payment::create([
            'user_id' => $payer->id, 'beneficiary_id' => $beneficiary->id, 'kind' => $kind,
            'item_id' => $itemId, 'quantity' => $quantity, 'amount' => $amount,
            'reference' => (string) Str::uuid(), 'provider' => config('brainshare.payments'),
        ]);
    }

    private function bundle(string $kind, int $index, User $payer): array
    {
        abort_if($kind === 'school_credits' && ($payer->role !== 'school_admin' || ! $payer->school_id), 403);
        $bundle = config("brainshare.{$kind}")[$index] ?? abort(422, 'Unknown bundle.');

        return [$bundle['price'], $bundle['credits'], $kind === 'school_credits' ? $payer->school_id : null];
    }

    private function priced(int $price, int $id, bool $owned): array
    {
        abort_if($owned, 422, 'This is already yours.');
        abort_if($price < 1, 422, 'This is free.');

        return [$price, 1, $id];
    }

    /** Safe to call twice: only a payment that is not yet paid is fulfilled. */
    public function fulfil(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $p = Payment::lockForUpdate()->find($payment->id);
            if ($p->status === 'paid') {
                return;
            }
            $p->update(['status' => 'paid', 'paid_at' => now()]);
            $user = User::lockForUpdate()->find($p->beneficiary_id);

            match ($p->kind) {
                'credits' => $user->increment('ai_credits', $p->quantity),
                'school_credits' => School::whereKey($p->item_id)->increment('ai_credits', $p->quantity),
                'course' => DB::table('subscriptions')->insertOrIgnore([
                    'user_id' => $user->id, 'course_id' => $p->item_id, 'created_at' => now(), 'updated_at' => now(),
                ]),
                'book' => DB::table('book_purchases')->insertOrIgnore([
                    'user_id' => $user->id, 'library_book_id' => $p->item_id, 'created_at' => now(), 'updated_at' => now(),
                ]),
                'pass' => $user->forceFill([
                    'library_until' => Carbon::parse($user->library_until ?? now())->max(now())->addDays($p->quantity),
                ])->save(),
            };

            if ($p->kind === 'course' && ($course = Course::find($p->item_id)) && ! $course->official) {
                $this->earn($p, $course->school_id ? null : $course->user_id, $course->school_id, "Course: {$course->topic}", $p->amount);
            }
            if ($p->kind === 'book' && ($book = LibraryBook::find($p->item_id))) {
                $this->earn($p, $book->author_id, null, "Book: {$book->title}", $p->amount);
            }
        });
    }

    private function earn(?Payment $p, ?int $userId, ?int $schoolId, string $item, int $gross): void
    {
        $fee = (int) round($gross * config('brainshare.fee_percent') / 100);
        DB::table('earnings')->insert([
            'user_id' => $userId, 'school_id' => $schoolId, 'payment_id' => $p?->id, 'item' => $item,
            'gross' => $gross, 'fee' => $fee, 'amount' => $gross - $fee, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Splits unshared library pass money between authors by the pages pass holders opened. */
    public function shareLibraryPool(): int
    {
        return DB::transaction(function () {
            $payments = Payment::where('kind', 'pass')->where('status', 'paid')->whereNull('shared_at')->lockForUpdate()->get();
            $reads = DB::table('page_reads as r')->join('library_books as b', 'b.id', '=', 'r.library_book_id')
                ->whereNull('r.shared_at')->groupBy('b.author_id')->selectRaw('b.author_id, COUNT(*) as pages')->get();
            $pool = (int) $payments->sum('amount');
            $total = (int) $reads->sum('pages');
            if (! $pool || ! $total) {
                return 0;
            }
            foreach ($reads as $row) {
                $this->earn(null, $row->author_id, null, "Library pass: {$row->pages} pages read", intdiv($pool * $row->pages, $total));
            }
            Payment::whereKey($payments->modelKeys())->update(['shared_at' => now()]);
            DB::table('page_reads')->whereNull('shared_at')->update(['shared_at' => now()]);

            return $pool;
        });
    }

    // Pesapal API 3.0

    private function pesapal()
    {
        $base = config('brainshare.pesapal.url');
        $token = Cache::remember('pesapal-token', 240, fn () => Http::acceptJson()->timeout(30)
            ->post("{$base}/api/Auth/RequestToken", [
                'consumer_key' => config('brainshare.pesapal.key'),
                'consumer_secret' => config('brainshare.pesapal.secret'),
            ])->throw()->json('token') ?? throw new RuntimeException('Pesapal refused the keys.'));

        return Http::acceptJson()->timeout(30)->withToken($token)->baseUrl("{$base}/api/");
    }

    public function checkoutUrl(Payment $p): string
    {
        $user = User::find($p->user_id);
        abort_unless($user->email, 422, 'Add an email address on your Account page before paying.');

        $data = $this->pesapal()->post('Transactions/SubmitOrderRequest', [
            'id' => $p->reference,
            'currency' => config('brainshare.currency'),
            'amount' => $p->amount,
            'description' => 'BrainShare '.str_replace('_', ' ', $p->kind),
            'callback_url' => url('/pay/callback'),
            'notification_id' => config('brainshare.pesapal.ipn_id'),
            'billing_address' => ['email_address' => $user->email, 'first_name' => Str::before($user->name, ' ')],
        ])->throw()->json();

        if (empty($data['redirect_url'])) {
            throw new RuntimeException('Pesapal did not return a payment page.');
        }
        $p->update(['tracking_id' => $data['order_tracking_id']]);

        return $data['redirect_url'];
    }

    /** Asks Pesapal directly. The callback's own parameters are never trusted. */
    public function verify(Payment $p): Payment
    {
        if ($p->status === 'paid' || $p->provider !== 'pesapal' || ! $p->tracking_id) {
            return $p;
        }
        $s = $this->pesapal()->get('Transactions/GetTransactionStatus', ['orderTrackingId' => $p->tracking_id])->throw()->json();
        $matches = ($s['merchant_reference'] ?? '') === $p->reference
            && (float) ($s['amount'] ?? 0) >= $p->amount && ($s['currency'] ?? '') === config('brainshare.currency');

        if (($s['status_code'] ?? null) === 1 && $matches) {
            $this->fulfil($p);
        } elseif (in_array($s['status_code'] ?? null, [2, 3], true)) {
            $p->update(['status' => 'failed']);
        }

        return $p->fresh();
    }

    public function registerIpn(): string
    {
        return $this->pesapal()->post('URLSetup/RegisterIPN', [
            'url' => url('/pay/ipn'), 'ipn_notification_type' => 'GET',
        ])->throw()->json('ipn_id');
    }
}
