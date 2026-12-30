@extends('layout')

@section('content')
<section>
    <h1>Earnings</h1>
    <p>Earned {{ number_format($earned) }}, paid out {{ number_format($paid) }},
        <strong>owed to you {{ number_format($earned - $paid) }}</strong> {{ config('brainshare.currency') }}.</p>
    <table>
        <tr><th>Date</th><th>Item</th><th>Price</th><th>Service fee</th><th>Yours</th></tr>
        @foreach ($rows as $r)
            <tr><td>{{ substr($r->created_at, 0, 10) }}</td><td>{{ $r->item }}</td><td>{{ number_format($r->gross) }}</td>
                <td>{{ number_format($r->fee) }}</td><td>{{ number_format($r->amount) }}</td></tr>
        @endforeach
    </table>
</section>
@endsection
