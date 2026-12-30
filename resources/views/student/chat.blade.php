@extends('layout')

@section('title', 'Ask BrainShare — BrainShare')

@section('content')
<div class="student-chat">
    <section class="learning-launcher chat-launcher" id="chat-start">
        <div class="launcher-copy"><span class="launcher-icon">✦</span><div><span class="eyebrow">Ask BrainShare</span><h1>What do you want to learn today?</h1><p>Ask a focused question or turn a whole study area into your own self-paced course.</p></div></div>
        <form method="post" action="/start" class="learning-form">
            @csrf
            <input name="topic" maxlength="200" placeholder="e.g. Explain photosynthesis simply" value="{{ old('topic') }}" required aria-label="Study topic">
            <div class="learning-form-actions"><button class="btn btn-primary" name="choice" value="ask" type="submit">Ask BrainShare <span aria-hidden="true">→</span></button><button class="btn btn-soft" name="choice" value="course" type="submit">Generate my course <span aria-hidden="true">✦</span></button></div>
        </form>
        <p class="launcher-note">Your questions and courses stay in your learning hub, ready whenever you want to continue.</p>
    </section>

    @if ($conversation)
        <section class="chat-history">
            <div class="chat-history-heading"><div><span class="eyebrow">Your conversation</span><h2>{{ $conversation->title }}</h2></div><a class="text-link" href="/chat">Start a new question <span aria-hidden="true">→</span></a></div>
            <div class="chat-messages">
                @foreach ($conversation->messages as $message)
                    <article class="chat-message {{ $message->role === 'user' ? 'chat-message-mine' : 'chat-message-ai' }}">
                        <span class="chat-message-label">{{ $message->role === 'user' ? 'You' : 'BrainShare AI' }}</span>
                        <div class="chat-message-body">
                            @if ($message->role === 'user')
                                {{ $message->content }}
                            @else
                                {!! \Illuminate\Support\Str::markdown($message->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                                @include('source', ['sources' => $message->sources])
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="chat-composer noprint" id="latest">
        <div class="chat-composer-heading"><div><span class="eyebrow">Continue learning</span><h2>{{ $conversation ? 'Ask a follow-up question' : 'Ask your first question' }}</h2></div><span class="chat-status"><i></i> AI tutor ready</span></div>
        <form method="post" action="/chat">
            @csrf
            <input type="hidden" name="conversation_id" value="{{ $conversation?->id }}">
            <textarea name="question" rows="3" maxlength="2000" placeholder="Type your question here..." required>{{ old('question') }}</textarea>
            <div class="chat-composer-footer"><small>Ask for an explanation, example, summary or revision help.</small><button class="btn btn-primary" type="submit">Send question <span aria-hidden="true">→</span></button></div>
        </form>
    </section>
</div>
@endsection
