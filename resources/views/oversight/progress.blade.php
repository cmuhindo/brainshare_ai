@extends('layout')

@section('content')
<section>
    <h1>{{ $student['name'] }}</h1>
    <p>{{ $student['class_level'] }}, {{ $student['school'] }}<br>Questions asked: {{ $questions_asked }}</p>
</section>

@if (auth()->user()->role === 'parent')
<section>
    <h2>Public profile</h2>
    <p>If you consent, anyone with the link can see your child's first name, initial, exam average and awards. Not their school.</p>
    @if ($student['public_profile']) <p>{{ url('/students/'.$student['public_id'].'/me') }}</p> @endif
    <form method="post" action="/children/{{ $student['id'] }}/profile">
        @csrf
        <button name="public" value="{{ $student['public_profile'] ? 0 : 1 }}">{{ $student['public_profile'] ? 'Turn off' : 'I consent, turn on' }}</button>
    </form>
</section>
@endif

<section>
    <h2>Courses</h2>
    @forelse ($courses as $course)
        <p>{{ $course->topic }} ({{ $course->level }})</p>
    @empty
        <p>No courses yet.</p>
    @endforelse
</section>

<section>
    <h2>Test results</h2>
    <table>
        <tr><th>Lesson</th><th>Score</th><th>Date</th></tr>
        @forelse ($tests as $test)
            <tr>
                <td>{{ $test['lesson'] }}</td>
                <td>{{ $test['score'] }}/{{ $test['total'] }}</td>
                <td>{{ $test['date']->timezone('Africa/Kampala')->format('j M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="3">No tests taken yet.</td></tr>
        @endforelse
    </table>
</section>

<section>
    <h2>Teachers' guidance</h2>
    @forelse ($notes as $note)
        <p>{{ $note->body }}<br><span class="source">{{ $note->teacher->name }}</span></p>
    @empty
        <p>No guidance yet.</p>
    @endforelse

    @if (auth()->user()->role === 'teacher')
        <form method="post" action="/students/{{ $student['id'] }}/notes">
            @csrf
            <textarea name="body" rows="3" maxlength="2000" required></textarea>
            <button>Save guidance</button>
        </form>
    @endif
</section>
@endsection
