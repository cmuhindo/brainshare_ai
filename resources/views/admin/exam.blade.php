@extends('layout')

@section('content')
<section>
    <h1>{{ $exam->level }} {{ $exam->subject }}, {{ substr($exam->day, 0, 10) }} ({{ $exam->status }})</h1>
    <form method="post" action="/admin/exams/{{ $exam->id }}/regenerate">@csrf<button>Write a new paper</button></form>
    <form method="post" action="/admin/exams/{{ $exam->id }}/withdraw">@csrf<button>Withdraw this paper</button></form>
</section>
@foreach ($exam->questions as $q)
    <section>
        <p><strong>{{ $q->topic }}</strong><br>{{ $q->question }}</p>
        @if ($q->type === 'choice')
            <ol>@foreach ($q->options as $i => $option) <li>{{ $option }} @if ((string) $i === $q->answer) <strong>(correct)</strong> @endif</li> @endforeach</ol>
        @else
            <p>Model answer: {{ $q->answer }}</p>
        @endif
        <p class="source">{{ $q->explanation }}</p>
        <form method="post" action="/admin/questions/{{ $q->id }}">@csrf @method('DELETE')<button>Remove question</button></form>
    </section>
@endforeach
@endsection
