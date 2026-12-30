@extends('layout')

@section('content')
<section>
    <h1>Daily papers</h1>
    <p>Each line here gets a new paper every day, which costs API credit. Tomorrow's paper is written today so you can check it.</p>
    <form method="post" action="/admin/exam-subjects">
        @csrf
        <input name="subject" placeholder="Subject, e.g. Biology" required>
        <input name="level" placeholder="Class, e.g. S.1" required>
        <button>Add</button>
    </form>
    @foreach ($subjects as $subject)
        <form method="post" action="/admin/exam-subjects/{{ $subject->id }}">
            @csrf @method('DELETE')
            {{ $subject->level }} {{ $subject->subject }} <button>Stop</button>
        </form>
    @endforeach
</section>
<section>
    <h2>Today and ahead</h2>
    <table>
        <tr><th>Day</th><th>Paper</th><th>Status</th><th>Questions</th></tr>
        @forelse ($exams as $exam)
            <tr>
                <td>{{ substr($exam->day, 0, 10) }}</td>
                <td><a href="/admin/exams/{{ $exam->id }}">{{ $exam->level }} {{ $exam->subject }}</a></td>
                <td>{{ $exam->status }}</td>
                <td>{{ $exam->questions_count }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No papers yet. The scheduler writes them.</td></tr>
        @endforelse
    </table>
</section>
@endsection
