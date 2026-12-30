@extends('layout')

@section('content')
<section>
    <h1>Marketplace</h1>
    <form method="get" action="/market">
        <input name="q" value="{{ request('q') }}" placeholder="Search courses">
        <input name="subject" value="{{ request('subject') }}" placeholder="Subject">
        <input name="level" value="{{ request('level') }}" placeholder="Class, e.g. S.1">
        <select name="show">
            <option value="">Everything</option>
            <option value="curriculum" @selected(request('show') === 'curriculum')>Standard curriculum</option>
            <option value="following" @selected(request('show') === 'following')>Schools and teachers I follow</option>
        </select>
        <button>Search</button>
    </form>
</section>
@forelse ($courses as $course)
    <section>
        <h3>{{ $course['topic'] }}</h3>
        <p>{{ $course['subject'] }}, {{ $course['level'] }}. By
            @if ($course['profile']) <a href="{{ $course['profile'] }}">{{ $course['by'] }}</a> @else {{ $course['by'] }} @endif
            <br><strong>{{ $course['price'] ? config('brainshare.currency').' '.number_format($course['price']) : 'Free' }}</strong></p>
        @if ($course['subscribed'])
            <a href="/courses/{{ $course['id'] }}">Open course</a>
        @elseif (! $course['price'] && auth()->user()->role === 'student')
            <form method="post" action="/market/{{ $course['id'] }}/subscribe">@csrf<button>Subscribe</button></form>
        @elseif ($course['price'] && in_array(auth()->user()->role, ['student', 'parent']))
            <form method="post" action="/store/buy">
                @csrf
                <input type="hidden" name="kind" value="course"><input type="hidden" name="item" value="{{ $course['id'] }}">
                @include('billing.for')
                <button>Buy</button>
            </form>
        @endif
        @if ($course['follow'])
            <form method="post" action="/follow">
                @csrf
                <input type="hidden" name="kind" value="{{ $course['follow']['kind'] }}">
                <input type="hidden" name="id" value="{{ $course['follow']['id'] }}">
                <button>{{ $course['follow']['following'] ? 'Unfollow' : 'Follow' }}</button>
            </form>
        @endif
    </section>
@empty
    <section>Nothing here yet. You can always make your own course on the Learn page.</section>
@endforelse
@endsection
