<?php

namespace App\Http\Controllers;

use App\Jobs\IndexBook;
use App\Models\Book;
use App\Models\Course;
use App\Models\LibraryBook;
use App\Models\Payment;
use App\Models\School;
use App\Models\User;
use App\Services\Billing;
use App\Services\ExamHall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'books' => Book::latest()->withCount('chunks')->get(),
            'counts' => User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
            'schools' => School::whereNull('approved_at')->get(),
            'creators' => User::whereIn('role', ['teacher', 'author'])->whereNull('verified_at')->get(),
            'payments' => Payment::with('user:id,name')->where('status', 'pending')->where('provider', 'manual')
                ->whereNotNull('note')->get(),
            'owed' => $this->owed(),
            'courses' => Course::whereNotNull('published_at')->latest('published_at')->limit(50)->get(),
            'library' => LibraryBook::whereNotNull('published_at')->latest('published_at')->limit(50)->get(),
        ]);
    }

    public function upload(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190', 'subject' => 'nullable|string|max:120',
            'level' => 'nullable|string|max:30', 'pdf' => 'required|file|mimes:pdf|max:51200',
        ]);
        unset($data['pdf']);
        IndexBook::dispatch(Book::create([...$data, 'path' => $request->file('pdf')->store('books')]));

        return back()->with('status', 'Uploaded. The book is being indexed.');
    }

    public function destroy(Book $book)
    {
        Storage::delete($book->path);
        $book->delete();

        return back()->with('status', 'Book removed.');
    }

    public function approveSchool(School $school)
    {
        $school->update(['approved_at' => now()]);

        return back()->with('status', "{$school->name} approved. Its code is {$school->code}.");
    }

    /** Verification lets a teacher or author publish and sell. It does not give access to any school's students. */
    public function verify(User $user)
    {
        abort_unless(in_array($user->role, ['teacher', 'author'], true), 404);
        $user->forceFill(['verified_at' => now()])->save();

        return back()->with('status', "{$user->name} verified.");
    }

    public function decidePayment(Request $request, Payment $payment, Billing $billing)
    {
        abort_unless($payment->provider === 'manual' && $payment->status === 'pending', 422);
        $request->boolean('approve') ? $billing->fulfil($payment) : $payment->update(['status' => 'failed']);

        return back()->with('status', 'Saved.');
    }

    public function payout(Request $request)
    {
        $data = $request->validate([
            'who' => 'required|regex:/^(user|school):\d+$/', 'amount' => 'required|integer|min:1', 'note' => 'required|string|max:190',
        ]);
        [$kind, $id] = explode(':', $data['who']);
        $row = $this->owed()->firstWhere('who', $data['who']);
        abort_if(! $row || $data['amount'] > $row['balance'], 422, 'That is more than is owed.');

        DB::table('payouts')->insert([
            "{$kind}_id" => $id, 'amount' => $data['amount'], 'note' => $data['note'],
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('status', 'Payout recorded.');
    }

    public function sharePool(Billing $billing)
    {
        $pool = $billing->shareLibraryPool();

        return back()->with('status', $pool ? "Shared {$pool} between authors." : 'Nothing to share yet.');
    }

    public function unpublish(string $type, int $id)
    {
        ($type === 'course' ? Course::findOrFail($id) : LibraryBook::findOrFail($id))->update(['published_at' => null]);

        return back()->with('status', 'Removed from the marketplace.');
    }

    public function awards(Request $request, ExamHall $hall)
    {
        $filters = $request->only('period', 'level', 'subject');

        return view('admin.awards', ['rows' => $hall->leaderboard($request->user(), $filters)]);
    }

    /** Also the way to give anyone AI credits, for prizes or testing. */
    public function award(Request $request)
    {
        $data = $request->validate([
            'who' => 'required|string', 'title' => 'required|string|max:190',
            'sponsor' => 'nullable|string|max:120', 'credits' => 'required|integer|min:0|max:100000',
        ]);
        $user = User::where('id', ctype_digit($data['who']) ? $data['who'] : 0)
            ->orWhere('email', $data['who'])->orWhere('username', $data['who'])->firstOrFail();

        DB::transaction(function () use ($user, $data) {
            DB::table('awards')->insert([
                'user_id' => $user->id, 'title' => $data['title'], 'sponsor' => $data['sponsor'] ?? null,
                'credits' => $data['credits'], 'created_at' => now(), 'updated_at' => now(),
            ]);
            $user->increment('ai_credits', $data['credits']);
        });

        return back()->with('status', "Awarded to {$user->name}.");
    }

    private function owed()
    {
        $rows = collect();
        foreach (['user' => User::class, 'school' => School::class] as $kind => $model) {
            $earned = DB::table('earnings')->whereNotNull("{$kind}_id")->groupBy("{$kind}_id")
                ->selectRaw("{$kind}_id as id, SUM(amount) as total")->pluck('total', 'id');
            $paid = DB::table('payouts')->whereNotNull("{$kind}_id")->groupBy("{$kind}_id")
                ->selectRaw("{$kind}_id as id, SUM(amount) as total")->pluck('total', 'id');
            foreach ($earned as $id => $total) {
                $balance = (int) $total - (int) ($paid[$id] ?? 0);
                if ($balance > 0) {
                    $rows->push(['who' => "{$kind}:{$id}", 'name' => $model::find($id)?->name, 'balance' => $balance]);
                }
            }
        }

        return $rows;
    }
}
