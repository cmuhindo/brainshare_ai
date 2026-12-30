@extends('layout')

@section('content')
@php $result = session('result'); @endphp
<section>
    <h1>{{ $lesson['title'] }}</h1>
    {!! \Illuminate\Support\Str::markdown($lesson['content'] ?? 'This lesson is not ready yet.', ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
    @include('source', ['sources' => $lesson['sources']])
    <p class="noprint">Press Ctrl+P to print these notes.</p>
</section>

@if ($lesson['quiz'])
<section id="test">
    <h2>Test yourself</h2>
    @if ($result) <p><strong>You scored {{ $result['score'] }} out of {{ $result['total'] }}.</strong></p> @endif
    <form method="post" action="/lessons/{{ $lesson['id'] }}/quiz">
        @csrf
        @foreach ($lesson['quiz'] as $i => $question)
            <fieldset>
                <p>{{ $i + 1 }}. {{ $question['question'] }}</p>
                @foreach ($question['options'] as $o => $option)
                    <label><input type="radio" name="answers[{{ $i }}]" value="{{ $o }}" required
                        @checked($result && (string) old("answers.$i") === (string) $o)> {{ $option }}</label><br>
                @endforeach
                @if ($result)
                    @php $marked = $result['results'][$i]; @endphp
                    <p>{{ $marked['right'] ? 'Correct.' : 'Not correct. The answer is: '.$question['options'][$marked['correct']].'.' }}
                        {{ $marked['explanation'] }}</p>
                @endif
            </fieldset>
        @endforeach
        <button>Check my answers</button>
    </form>
</section>
@endif
@endsection
