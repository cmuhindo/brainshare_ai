@extends('layout')

@php
    $working = $course->status === 'pending' || $course->lessons->contains('status', 'pending');
    $failed = $course->status === 'failed' || $course->lessons->contains('status', 'failed');
@endphp

@section('head')
    @if ($working) <meta http-equiv="refresh" content="15"> @endif
@endsection

@section('content')
<section>
    <h1>{{ $course->topic }} ({{ $course->level }})</h1>
    @if ($working) <p>Your course is being written. This page refreshes by itself.</p> @endif
    @if ($failed && $course->user_id === auth()->id())
        <form method="post" action="/courses/{{ $course->id }}/retry">@csrf<button>Something failed. Try again</button></form>
    @endif

    @foreach ($course->lessons->groupBy('unit_no') as $unitNo => $lessons)
        <h2>{{ $unitNo }}. {{ $lessons->first()->unit_title }}</h2>
        @foreach ($lessons as $lesson)
            <p>
                {{ $unitNo }}.{{ $lesson->position }}
                @if ($lesson->status === 'ready')
                    <a href="/lessons/{{ $lesson->id }}">{{ $lesson->title }}</a>
                @else
                    {{ $lesson->title }} <span class="source">({{ $lesson->status }})</span>
                @endif
            </p>
        @endforeach
    @endforeach
</section>
@endsection
