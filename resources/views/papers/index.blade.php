@extends('layout')

@section('content')
<section>
    <h1>Past papers</h1>
    @forelse ($papers as $paper)
        <p><a href="/papers/{{ $paper['id'] }}">{{ $paper['year'] }} {{ $paper['level'] }} {{ $paper['subject'] }}</a>, {{ $paper['board'] }}</p>
    @empty
        <p>No past papers yet.</p>
    @endforelse
</section>
@endsection
