@extends('layout')

@section('title', 'BrainShare — AI-powered learning for every student')

@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="eyebrow">AI-powered eLearning platform</div>
            <h1>Learning that meets students where they are.</h1>
            <p class="lede">BrainShare brings lessons, books, past papers and an always-available AI study companion together in one focused learning space.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="{{ route('login') }}">Sign in to learn <span aria-hidden="true">→</span></a>
                <a class="btn btn-soft" href="{{ url('/register/student') }}">Create a student account</a>
            </div>
            <div class="trust-row" aria-label="BrainShare benefits"><span>Learn at your pace</span><span>Built for schools</span><span>Works remotely</span></div>
        </div>
        <div class="hero-visual" aria-label="BrainShare learning dashboard illustration">
            <div class="visual-orbit"></div>
            <div class="visual-panel">
                <div class="panel-top"><span>My learning path</span><span class="live-dot">AI tutor online</span></div>
                <div class="progress-card"><small>Today’s momentum</small><h3 style="color:#fff;margin:.25rem 0 0">Keep your streak going</h3><div class="progress-line"><i></i></div><small>72% of your weekly goal</small></div>
                <div class="lesson-list">
                    <div class="lesson"><span class="lesson-icon">✓</span><div><strong>Biology · Cells</strong><small>Lesson complete</small></div></div>
                    <div class="lesson"><span class="lesson-icon">✦</span><div><strong>Ask your AI tutor</strong><small>Get a clear explanation</small></div></div>
                    <div class="lesson"><span class="lesson-icon">↗</span><div><strong>Past paper practice</strong><small>Build exam confidence</small></div></div>
                </div>
            </div>
            <div class="hero-learner-card"><img src="{{ asset('images/brainshare-hero-learner.jpg') }}" alt="African student studying with a smartphone" loading="eager"><span><strong>Learn anywhere</strong><small>with BrainShare</small></span></div>
            <div class="float-chip"><b>✦</b><span>Personalised support<br><small>whenever you need it</small></span></div>
        </div>
    </div>
</section>

<section class="section media-section" id="stories">
    <div class="container">
        <div class="section-heading"><div class="eyebrow">See BrainShare in action</div><h2>Learning support that travels with you.</h2><p>Explore how BrainShare helps students discover resources, ask better questions and keep learning beyond the classroom.</p></div>
        <div class="video-grid">
            <article class="video-card"><div class="video-frame"><iframe src="https://www.youtube-nocookie.com/embed/KLpU79gmYjE" title="BrainShare learning video" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div><div class="video-copy"><span class="video-label">Watch · 01</span><h3>Discover a smarter way to learn</h3><p>See how an AI-powered learning companion can make study time more focused and useful.</p></div></article>
            <article class="video-card"><div class="video-frame"><iframe src="https://www.youtube-nocookie.com/embed/2_KBE0MAlgY" title="BrainShare remote learning video" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div><div class="video-copy"><span class="video-label">Watch · 02</span><h3>Keep learning beyond the classroom</h3><p>Learn more about flexible, accessible support for students, families and schools.</p></div></article>
        </div>
        <div class="learner-story">
            <div class="learner-photo"><img src="{{ asset('images/brainshare-learner.jpg') }}" alt="Young African learner studying with a smartphone" loading="lazy"><span class="photo-badge">Learning anywhere</span></div>
            <div class="learner-copy"><div class="eyebrow">Made for real student life</div><h3>Every learner deserves a helpful next step.</h3><p>Whether a student is revising at home, travelling to school or asking a question over WhatsApp, BrainShare keeps useful learning support within reach.</p><a class="btn btn-soft" href="https://wa.me/256200911937" target="_blank" rel="noopener">Talk to the learning team →</a></div>
        </div>
    </div>
</section>

<section class="section gsm-section" id="gsm-learning">
    <div class="container gsm-grid">
        <div class="gsm-visual">
            <div class="gsm-glow"></div>
            <img src="{{ asset('images/brainshare-gsm-phone.png') }}" alt="Simple GSM phone used to call the BrainShare AI eLearning Assistant" loading="lazy">
            <span class="gsm-badge">No data bundle needed</span>
        </div>
        <div class="gsm-copy">
            <div class="eyebrow">Learning beyond the internet</div>
            <h2>A simple phone can open a world of learning.</h2>
            <p>Students in rural areas should not be left behind because they do not have a smartphone or internet access. With BrainShare’s AI voice agent, learners can use an ordinary GSM phone to call, ask questions and get help from our AI eLearning Assistant.</p>
            <div class="gsm-points">
                <div><span>1</span><p><strong>Call the learning assistant</strong><small>Use any ordinary GSM phone to reach the BrainShare voice agent.</small></p></div>
                <div><span>2</span><p><strong>Ask your question</strong><small>Speak naturally about a topic, lesson or homework problem.</small></p></div>
                <div><span>3</span><p><strong>Learn by listening</strong><small>Receive clear guidance and keep learning wherever you live.</small></p></div>
            </div>
            <a class="btn btn-primary" href="tel:+256200911937">Call +256 200 911 937 <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="section" id="how-it-works">
    <div class="container" id="for-everyone">
        <div class="section-heading"><div class="eyebrow">One platform, more possibilities</div><h2>Everything students need to move forward.</h2><p>From first question to final revision, BrainShare turns scattered resources into a guided, supportive learning journey.</p></div>
        <div class="feature-grid">
            <article class="feature-card"><div class="feature-icon">✦</div><h3>AI study companion</h3><p>Ask questions in plain language, generate structured courses and learn from explanations grounded in your study resources.</p></article>
            <article class="feature-card"><div class="feature-icon">▤</div><h3>A growing learning library</h3><p>Access books, lessons, courses and past papers in one place, with tools designed for everyday student progress.</p></article>
            <article class="feature-card"><div class="feature-icon">↗</div><h3>Progress that feels visible</h3><p>Practise, review, take exams and see your momentum build with a learning experience that keeps you moving.</p></article>
        </div>
    </div>
</section>

<section class="section" id="support">
    <div class="container split">
        <div class="callout"><div class="eyebrow" style="color:var(--lime)">Remote learning support</div><h2>Help is only a message or call away.</h2><p>Students can continue learning beyond the classroom with the BrainShare WhatsApp chatbot and voice agent.</p><a class="btn btn-soft" href="https://wa.me/256200911937" target="_blank" rel="noopener">Chat on WhatsApp →</a></div>
        <div class="channel-grid">
            <div class="channel"><span class="channel-badge">WA</span><div><strong>WhatsApp chatbot</strong><p>Ask questions and get learning support from wherever you are.</p><a class="phone" href="https://wa.me/256200911937" target="_blank" rel="noopener">+256 200 911 937</a></div></div>
            <div class="channel"><span class="channel-badge">☎</span><div><strong>Voice learning agent</strong><p>Prefer to speak? Call the same number for remote learning support.</p><a class="phone" href="tel:+256200911937">+256 200 911 937</a></div></div>
            <div class="channel"><span class="channel-badge">◎</span><div><strong>Designed for real learning</strong><p>Students, parents, teachers and schools can each play their part in progress.</p></div></div>
        </div>
    </div>
</section>

<section class="cta"><div class="container cta-inner"><div><h2>Ready to learn with more confidence?</h2><p>Start with a free student account, or sign in to continue your learning journey.</p></div><div class="hero-actions" style="margin:0"><a class="btn btn-dark" href="{{ route('login') }}">Go to login</a><a class="btn btn-ghost" href="{{ url('/register/student') }}">Register</a></div></div></section>
@endsection
