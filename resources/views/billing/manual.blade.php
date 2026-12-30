@extends('layout')

@section('content')
<section>
    <h1>Pay {{ config('brainshare.currency') }} {{ number_format($payment->amount) }}</h1>
    <p>{{ config('brainshare.manual_instructions') }}</p>
    <form method="post" action="/store/payments/{{ $payment->id }}">
        @csrf
        <input name="note" placeholder="Mobile money transaction ID" maxlength="100" required>
        <button>I have paid</button>
    </form>
</section>
@endsection
