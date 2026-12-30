@extends('layout')

@section('content')
@php $money = fn ($n) => config('brainshare.currency').' '.number_format($n); @endphp
<section>
    <h1>Store</h1>
    <p>AI credits: {{ $balance['free'] }} free today, {{ $balance['school'] }} from your school, {{ $balance['own'] }} of your own.</p>
    <p class="source">A question costs {{ config('brainshare.costs.ask') }}, past paper help {{ config('brainshare.costs.paper') }},
        a lesson {{ config('brainshare.costs.lesson') }}, a full course {{ config('brainshare.costs.course') }}.</p>
    @foreach (config('brainshare.credits') as $i => $bundle)
        <form method="post" action="/store/buy">
            @csrf
            <input type="hidden" name="kind" value="credits"><input type="hidden" name="item" value="{{ $i }}">
            @include('billing.for')
            <button>{{ $bundle['credits'] }} credits, {{ $money($bundle['price']) }}</button>
        </form>
    @endforeach
    @if (auth()->user()->role === 'school_admin')
        <h2>School plan (shared by your students and teachers)</h2>
        @foreach (config('brainshare.school_credits') as $i => $bundle)
            <form method="post" action="/store/buy">
                @csrf
                <input type="hidden" name="kind" value="school_credits"><input type="hidden" name="item" value="{{ $i }}">
                <button>{{ number_format($bundle['credits']) }} credits, {{ $money($bundle['price']) }}</button>
            </form>
        @endforeach
    @endif
</section>
<section>
    <h2>My payments</h2>
    <table>
        @forelse ($payments as $p)
            <tr><td>{{ substr($p->created_at, 0, 10) }}</td><td>{{ str_replace('_', ' ', $p->kind) }}</td>
                <td>{{ $money($p->amount) }}</td><td>{{ $p->status }}</td></tr>
        @empty
            <tr><td>No payments yet.</td></tr>
        @endforelse
    </table>
</section>
@endsection
