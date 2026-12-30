@extends('layout')

@section('content')
<h1>Ask BrainShare</h1>
@if ($conversation)
    @foreach ($conversation->messages as $message)
        <section @class(['mine' => $message->role === 'user'])>
            @if ($message->role === 'user')
                {{ $message->content }}
            @else
                {!! \Illuminate\Support\Str::markdown($message->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                @include('source', ['sources' => $message->sources])
            @endif
        </section>
    @endforeach
@endif

<section id="latest" class="noprint">
    <form method="post" action="/chat">
        @csrf
        <input type="hidden" name="conversation_id" value="{{ $conversation?->id }}">
        <textarea name="question" rows="3" maxlength="2000" placeholder="Type your question" required>{{ old('question') }}</textarea>
        <button>Send</button>
    </form>
</section>
@endsection
