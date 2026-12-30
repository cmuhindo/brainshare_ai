@extends('layout')

@section('content')
<section>
    <h1>What do you want to learn about today?</h1>
    @php $credits = app(\App\Services\Wallet::class)->balance(auth()->user()); @endphp
    <p class="source">AI credits: {{ array_sum($credits) }}. A question costs {{ config('brainshare.costs.ask') }}, a course {{ config('brainshare.costs.course') }}. <a href="/store">Get more</a></p>
    <form method="post" action="/start">
        @csrf
        <input name="topic" maxlength="200" placeholder="Respiration in plants and animals" value="{{ old('topic') }}" required>
        <p>
            <button name="choice" value="ask">I just want to ask questions about it</button>
            <button name="choice" value="course">Generate a full course for me</button>
        </p>
    </form>
</section>

<section>
    <h2>My courses</h2>
    @forelse ($courses as $course)
        <p><a href="/courses/{{ $course->id }}">{{ $course->topic }}</a> ({{ $course->level }})</p>
    @empty
        <p>No courses yet.</p>
    @endforelse
</section>

<section>
    <h2>My questions</h2>
    @forelse ($conversations as $conversation)
        <p><a href="/chat/{{ $conversation->id }}">{{ $conversation->title }}</a></p>
    @empty
        <p>No questions yet.</p>
    @endforelse
</section>

<section>
    <h2>Guidance from teachers</h2>
    @forelse ($notes as $note)
        <p>{{ $note->body }}<br><span class="source">{{ $note->teacher->name }}</span></p>
    @empty
        <p>No guidance yet.</p>
    @endforelse
    <p>Parent link code: <strong>{{ auth()->user()->link_code }}</strong><br>
        <span class="source">Give this only to your parent or guardian.</span></p>
</section>
@endsection
