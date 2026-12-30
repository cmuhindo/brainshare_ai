@extends('layout')

@section('content')
<section>
    <h1>{{ $paper['year'] }} {{ $paper['level'] }} {{ $paper['subject'] }}</h1>
    <p>{{ $paper['board'] }}. AI feedback is practice help, not an official grade.</p>
    <details>
        <summary>See the original paper, including diagrams</summary>
        @for ($i = 1; $i <= $paper['pages']; $i++)
            <img src="/papers/{{ $paper['id'] }}/pages/{{ $i }}" alt="Page {{ $i }}" loading="lazy" style="max-width:100%">
        @endfor
    </details>
</section>
@foreach ($paper['questions'] as $i => $q)
    <section id="q{{ $i }}">
        <p><strong>{{ $q['number'] }}.</strong> {!! nl2br(e($q['text'])) !!} @if ($q['marks']) <span class="source">({{ $q['marks'] }} marks)</span> @endif</p>
        @if (auth()->user()->role === 'student')
            <form method="post" action="/papers/{{ $paper['id'] }}/questions/{{ $i }}">
                @csrf
                <textarea name="answer" rows="4" maxlength="5000" placeholder="Write your answer">{{ $q['answer'] }}</textarea>
                <button name="mode" value="guide">Guide me</button>
                <button name="mode" value="mark">Mark my answer</button>
            </form>
        @endif
        @if ($q['feedback'])
            <div class="mine">{!! \Illuminate\Support\Str::markdown($q['feedback'], ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
        @endif
    </section>
@endforeach
@endsection
