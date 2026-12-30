@extends('layout')

@section('head')
    <meta name="robots" content="noindex">
@endsection

@section('content')
<section>
    <h1>{{ $title }}</h1>
    @foreach (array_filter($lines) as $line) <p>{{ $line }}</p> @endforeach
</section>
@if ($courses->isNotEmpty())
<section>
    <h2>Courses</h2>
    @foreach ($courses as $course)
        <p>{{ $course->topic }} ({{ $course->level }}), {{ $course->price ? config('brainshare.currency').' '.number_format($course->price) : 'Free' }}</p>
    @endforeach
    <p><a href="/login">Sign in to subscribe</a></p>
</section>
@endif
@endsection
