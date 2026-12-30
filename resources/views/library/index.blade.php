@extends('layout')

@section('content')
<section>
    <h1>Library</h1>
    <p>Books are read here on screen. A library pass opens every book for {{ config('brainshare.pass.days') }} days.</p>
    @if (in_array(auth()->user()->role, ['student', 'parent']))
        <form method="post" action="/store/buy">
            @csrf
            <input type="hidden" name="kind" value="pass">
            @include('billing.for')
            <button>Buy library pass, {{ config('brainshare.currency') }} {{ number_format(config('brainshare.pass.price')) }}</button>
        </form>
    @endif
</section>
@forelse ($books as $book)
    <section>
        <h3>{{ $book['title'] }}</h3>
        <p>By {{ $book['author'] }}. {{ $book['subject'] }} {{ $book['level'] }}. {{ $book['pages'] }} pages.<br>{{ $book['description'] }}</p>
        @if ($book['can_read']) <a href="/library/{{ $book['id'] }}">Read</a> @endif
        @if (! $book['owned'] && $book['price'] && in_array(auth()->user()->role, ['student', 'parent']))
            <form method="post" action="/store/buy">
                @csrf
                <input type="hidden" name="kind" value="book"><input type="hidden" name="item" value="{{ $book['id'] }}">
                @include('billing.for')
                <button>Buy, {{ config('brainshare.currency') }} {{ number_format($book['price']) }}</button>
            </form>
        @endif
    </section>
@empty
    <section>No books yet.</section>
@endforelse
@endsection
