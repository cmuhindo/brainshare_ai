@extends('layout')

@section('content')
<section>
    <h1>{{ $course->topic }} ({{ $course->level }})</h1>
    @if ($course->status === 'pending' || $course->lessons->contains('status', 'pending'))
        <p>The AI is writing. <a href="/create/{{ $course->id }}">Refresh</a></p>
    @endif
    <p>Read and correct every lesson before you publish.</p>
    @foreach ($course->lessons as $lesson)
        <p>{{ $lesson->unit_no }}.{{ $lesson->position }} <a href="/create/lessons/{{ $lesson->id }}">{{ $lesson->title }}</a>
            <span class="source">{{ $lesson->unit_title }}, {{ $lesson->status }}</span></p>
    @endforeach
</section>
<section>
    <h2>Add a lesson</h2>
    <form method="post" action="/create/{{ $course->id }}/lessons">
        @csrf
        <input type="number" name="unit_no" min="1" value="1" required>
        <input name="unit_title" placeholder="Topic" required>
        <input name="title" placeholder="Subtopic" required>
        <button name="method" value="write">Write it myself</button> <button name="method" value="ai">Write it with AI</button>
    </form>
</section>
<section>
    <h2>Marketplace</h2>
    <form method="post" action="/create/{{ $course->id }}/publish">
        @csrf
        @if ($course->official)
            <input type="hidden" name="price" value="0"><p>Curriculum courses are free.</p>
        @else
            <label>Price in {{ config('brainshare.currency') }} (0 is free)<br><input type="number" name="price" min="0" value="{{ $course->price }}" required></label>
        @endif
        <button name="publish" value="1">{{ $course->published_at ? 'Save' : 'Publish' }}</button>
        @if ($course->published_at) <button name="publish" value="0">Unpublish</button> @endif
    </form>
</section>
@endsection
