@extends('layout')

@section('content')
<section>
    <p><a href="/create/{{ $lesson->course_id }}">Back to the course</a></p>
    <form method="post" action="/create/lessons/{{ $lesson->id }}">
        @csrf
        <input name="title" value="{{ old('title', $lesson->title) }}" required>
        <textarea name="content" rows="20" required>{{ old('content', $lesson->content) }}</textarea>
        <h2>Test questions</h2>
        @foreach ($lesson->quiz ?? [] as $i => $q)
            <p>{{ $q['question'] }}<br><span class="source">Answer: {{ $q['options'][$q['correct']] }}</span><br>
                <label><input type="checkbox" name="remove[{{ $i }}]" value="1"> Remove</label></p>
        @endforeach
        <h3>Add a question</h3>
        <input name="question" placeholder="Question">
        @for ($o = 0; $o < 4; $o++)
            <label><input type="radio" name="correct" value="{{ $o }}" @checked($o === 0)> <input name="options[]" placeholder="Option {{ $o + 1 }}"></label><br>
        @endfor
        <input name="explanation" placeholder="Why that answer is right">
        <button>Save lesson</button>
    </form>
    <form method="post" action="/create/lessons/{{ $lesson->id }}">@csrf @method('DELETE')<button>Delete lesson</button></form>
</section>
@endsection
