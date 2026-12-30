<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Billing;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class BillingController extends Controller
{
    public function __construct(private Billing $billing) {}

    public function store(Request $request, Wallet $wallet)
    {
        $user = $request->user();

        return view('billing.store', [
            'balance' => $wallet->balance($user),
            'children' => $user->role === 'parent' ? $user->children : collect(),
            'payments' => Payment::where('user_id', $user->id)->latest()->limit(20)->get(),
        ]);
    }

    public function buy(Request $request)
    {
        $data = $request->validate([
            'kind' => 'required|in:credits,school_credits,course,book,pass',
            'item' => 'nullable|integer|min:0',
            'for' => 'nullable|integer',
        ]);
        $user = $request->user();
        // Parents may pay only for their own linked children.
        $for = empty($data['for']) ? $user : $user->children()->findOrFail($data['for']);
        abort_if($user->role === 'parent' && $for->is($user) && in_array($data['kind'], ['course', 'book', 'pass'], true),
            422, 'Choose which child this is for.');

        $payment = $this->billing->create($user, $for, $data['kind'], (int) ($data['item'] ?? 0));

        if ($payment->provider === 'pesapal') {
            try {
                return redirect()->away($this->billing->checkoutUrl($payment));
            } catch (Throwable $e) {
                report($e);
                $payment->update(['status' => 'failed']);

                return redirect('/store')->withErrors(['pay' => 'Payment could not start. Check your email address and try again.']);
            }
        }

        return view('billing.manual', ['payment' => $payment]);
    }

    /** Manual mobile money: the payer records the transaction ID for the admin to check. */
    public function note(Request $request, int $id)
    {
        $payment = Payment::where('user_id', $request->user()->id)->where('status', 'pending')->findOrFail($id);
        $payment->update($request->validate(['note' => 'required|string|max:100']));

        return redirect('/store')->with('status', 'Thank you. Your purchase opens once the payment is confirmed.');
    }

    public function callback(Request $request)
    {
        $payment = $this->confirm($request);

        return redirect('/store')->with('status', match ($payment?->status) {
            'paid' => 'Payment received.',
            'failed' => 'The payment did not go through.',
            default => 'We are waiting for your payment to be confirmed.',
        });
    }

    public function ipn(Request $request)
    {
        $payment = $this->confirm($request);

        return response()->json([
            'orderNotificationType' => $request->query('OrderNotificationType', 'IPNCHANGE'),
            'orderTrackingId' => $request->query('OrderTrackingId'),
            'orderMerchantReference' => $request->query('OrderMerchantReference'),
            'status' => $payment ? 200 : 500,
        ]);
    }

    private function confirm(Request $request): ?Payment
    {
        $payment = Payment::where('reference', (string) $request->query('OrderMerchantReference'))->first();

        try {
            return $payment ? $this->billing->verify($payment) : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public function earnings(Request $request)
    {
        $user = $request->user();
        [$column, $id] = $user->role === 'school_admin' ? ['school_id', $user->school_id] : ['user_id', $user->id];
        abort_unless($id, 404);

        return view('billing.earnings', [
            'rows' => DB::table('earnings')->where($column, $id)->orderByDesc('id')->limit(200)->get(),
            'earned' => (int) DB::table('earnings')->where($column, $id)->sum('amount'),
            'paid' => (int) DB::table('payouts')->where($column, $id)->sum('amount'),
        ]);
    }
}
