@extends('layout')

@section('title', 'My learning hub — BrainShare')

@section('content')
@php
    $credits = app(\App\Services\Wallet::class)->balance(auth()->user());
    $totalCredits = array_sum($credits);
@endphp

<div class="student-dashboard">
    <section class="student-welcome">
        <div>
            <div class="eyebrow">Your self-paced learning hub</div>
            <h1>Good to see you, {{ auth()->user()->name }}.</h1>
            <p>Choose a path for today: ask a question, build a course, practise for an exam or explore learning shared by your school community.</p>
        </div>
        <div class="student-credit-pill"><span>✦</span><div><small>AI credits available</small><strong>{{ $totalCredits }}</strong></div><a href="/store">Get more</a></div>
    </section>

    <section class="learning-launcher" id="start">
        <div class="launcher-copy"><span class="launcher-icon">✦</span><div><span class="eyebrow">Start with your goal</span><h2>What do you want to learn today?</h2><p>Ask BrainShare for a clear answer, or turn a study area into your own guided course.</p></div></div>
        <form method="post" action="/start" class="learning-form">
            @csrf
            <input name="topic" maxlength="200" placeholder="e.g. Respiration in plants and animals" value="{{ old('topic') }}" required aria-label="Study topic">
            <div class="learning-form-actions"><button class="btn btn-primary" name="choice" value="ask" type="submit">Ask BrainShare <span aria-hidden="true">→</span></button><button class="btn btn-soft" name="choice" value="course" type="submit">Generate my course <span aria-hidden="true">✦</span></button></div>
        </form>
        <p class="launcher-note">Your question becomes a conversation you can revisit. Your course becomes a personal study path you can complete at your own pace.</p>
    </section>

    <section class="journey-section">
        <div class="dashboard-heading"><div><span class="eyebrow">Your learning journey</span><h2>Pick up where you left off.</h2></div><a class="text-link" href="/market">Explore everything <span aria-hidden="true">→</span></a></div>
        <div class="journey-grid">
            <a class="journey-tile tile-green" href="/chat"><span class="tile-icon">✦</span><span class="tile-kicker">Ask anything</span><strong>Ask the AI tutor</strong><small>Get explanations for the questions on your mind.</small><span class="tile-arrow">→</span></a>
            <a class="journey-tile tile-lime" href="#my-courses"><span class="tile-icon">▤</span><span class="tile-kicker">Build your path</span><strong>My courses</strong><small>Organise self-paced study around what you need.</small><span class="tile-arrow">→</span></a>
            <a class="journey-tile tile-blue" href="/market"><span class="tile-icon">◈</span><span class="tile-kicker">Discover</span><strong>Marketplace</strong><small>Subscribe to courses from schools, teachers and BrainShare.</small><span class="tile-arrow">→</span></a>
            <a class="journey-tile tile-orange" href="/library"><span class="tile-icon">▥</span><span class="tile-kicker">Read and revise</span><strong>Digital library</strong><small>Read books and learning resources online.</small><span class="tile-arrow">→</span></a>
            <a class="journey-tile tile-purple" href="/exams"><span class="tile-icon">✓</span><span class="tile-kicker">Test yourself</span><strong>Exam centre</strong><small>Take tests, see results and build confidence.</small><span class="tile-arrow">→</span></a>
            <a class="journey-tile tile-dark" href="/leaderboard"><span class="tile-icon">↗</span><span class="tile-kicker">Compete and grow</span><strong>Leaderboard</strong><small>Compare progress and celebrate your improvement.</small><span class="tile-arrow">→</span></a>
        </div>
    </section>

    <section class="dashboard-stats" aria-label="Learning activity summary">
        <div><span class="stat-icon">▤</span><strong>{{ $courses->count() }}</strong><small>Courses in your path</small></div>
        <div><span class="stat-icon">✦</span><strong>{{ $conversations->count() }}</strong><small>AI conversations</small></div>
        <div><span class="stat-icon">✓</span><strong>{{ $notes->count() }}</strong><small>Teacher notes</small></div>
        <div><span class="stat-icon">↗</span><strong>{{ auth()->user()->class_level }}</strong><small>Your current class</small></div>
    </section>

    <section class="dashboard-content" id="my-courses">
        <div class="content-panel courses-panel">
            <div class="dashboard-heading"><div><span class="eyebrow">Your study paths</span><h2>My courses</h2></div><a class="text-link" href="#start">Create a course <span aria-hidden="true">→</span></a></div>
            @forelse ($courses->take(4) as $course)
                <a class="course-row" href="/courses/{{ $course->id }}"><span class="course-symbol">{{ $course->status === 'ready' ? '✓' : '↻' }}</span><span class="course-info"><strong>{{ $course->topic }}</strong><small>{{ $course->level }} · {{ ucfirst($course->status) }}</small></span><span class="course-arrow">→</span></a>
            @empty
                <div class="empty-state"><span>✦</span><strong>Your first course starts with a question.</strong><p>Tell BrainShare what you want to understand and generate a guided study path.</p><a class="btn btn-soft" href="#start">Start learning</a></div>
            @endforelse
            @if ($courses->count() > 4)<a class="panel-foot-link" href="#my-courses">View all {{ $courses->count() }} courses →</a>@endif
        </div>
        <div class="content-panel questions-panel">
            <div class="dashboard-heading"><div><span class="eyebrow">Keep exploring</span><h2>Recent questions</h2></div><a class="text-link" href="/chat">Ask a new one <span aria-hidden="true">→</span></a></div>
            @forelse ($conversations->take(4) as $conversation)
                <a class="question-row" href="/chat/{{ $conversation->id }}"><span class="question-dot"></span><span><strong>{{ $conversation->title }}</strong><small>{{ $conversation->level }}</small></span><span class="course-arrow">→</span></a>
            @empty
                <div class="empty-state compact"><span>?</span><strong>No questions yet.</strong><p>Your AI study conversations will appear here.</p></div>
            @endforelse
        </div>
    </section>

    <section class="guidance-strip">
        <div><span class="guidance-icon">◎</span><div><span class="eyebrow">Support around you</span><h2>Learning is easier with a team.</h2><p>Your teachers can leave guidance here, while the BrainShare community gives you more ways to practise and progress.</p></div></div>
        <div class="guidance-note">
            @forelse ($notes->take(1) as $note)
                <strong>“{{ $note->body }}”</strong><small>From {{ $note->teacher->name }}</small>
            @empty
                <strong>No teacher notes yet.</strong><small>When your teacher shares guidance, it will appear here.</small>
            @endforelse
        </div>
    </section>

    <p class="student-safety-note">Parent link code: <strong>{{ auth()->user()->link_code }}</strong> <span>Share this only with your parent or guardian.</span></p>
</div>
@endsection
