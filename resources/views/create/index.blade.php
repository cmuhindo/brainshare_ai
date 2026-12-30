@extends('layout')

@section('content')
<section>
    <h1>Courses I publish</h1>
    <form method="post" action="/create">
        @csrf
        <input name="topic" placeholder="Course title or topic" required>
        <input name="subject" placeholder="Subject" required>
        <input name="level" placeholder="Class, e.g. S.1" required>
        @if (auth()->user()->role === 'teacher' && auth()->user()->school_id && auth()->user()->approved_at)
            <p><label><input type="checkbox" name="for_school" value="1"> This belongs to my school (sales go to the school)</label></p>
        @endif
        <p><button name="method" value="ai">Draft it with AI</button> <button name="method" value="blank">Start empty</button></p>
    </form>
</section>
<section>
    @forelse ($courses as $course)
        <p><a href="/create/{{ $course->id }}">{{ $course->topic }}</a> ({{ $course->level }}),
            {{ $course->published_at ? 'published' : 'draft' }}, {{ $counts[$course->id] ?? 0 }} subscribers</p>
    @empty
        <p>No courses yet.</p>
    @endforelse
</section>
@endsection
