@extends('layout')

@section('content')
@php $parent = auth()->user()->role === 'parent'; @endphp
<section>
    <h1>{{ $parent ? 'My children' : 'My students' }}</h1>
    @if ($students->isEmpty())
        <p>
            @if ($parent)
                Add your child using the code on their Learn page.
            @elseif (! auth()->user()->approved_at)
                Your account is waiting for an admin to approve it.
            @else
                No students from your school have registered yet.
            @endif
        </p>
    @else
        <table>
            <tr><th>Name</th><th>Class</th><th>School</th></tr>
            @foreach ($students as $student)
                <tr>
                    <td><a href="/students/{{ $student['id'] }}">{{ $student['name'] }}</a></td>
                    <td>{{ $student['class_level'] }}</td>
                    <td>{{ $student['school'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</section>

@if ($parent)
<section>
    <h2>Add a child</h2>
    <form method="post" action="/children">
        @csrf
        <input name="link_code" maxlength="12" placeholder="Your child's link code" required>
        <button>Add child</button>
    </form>
</section>
@endif
@endsection
