@extends('layout')

@section('content')
<section>
    <h1>{{ $school->name }}</h1>
    <p>School code <strong>{{ $school->code }}</strong>. AI credits: {{ number_format($school->ai_credits) }}.
        @if ($school->approved_at) Public page: <a href="{{ $school->url() }}">{{ $school->url() }}</a>
        @else <br>Waiting for BrainShare to approve your school. @endif</p>
    <form method="post" action="/school/about">@csrf
        <textarea name="about" placeholder="About your school (shown publicly)">{{ $school->about }}</textarea><button>Save</button>
    </form>
</section>
<section>
    <h2>Waiting to join</h2>
    @forelse ($pending as $m)
        <form method="post" action="/school/members/{{ $m->id }}">
            @csrf {{ $m->name }} ({{ $m->role }}, {{ $m->class_level }} {{ $m->email }})
            <button name="approve" value="1">Approve</button> <button name="approve" value="0">Reject</button>
        </form>
    @empty
        <p>Nobody.</p>
    @endforelse
</section>
<section>
    <h2>Register students</h2>
    <p>One per line: <code>name, class, student number, email</code>. Number and email are optional.</p>
    <form method="post" action="/school/students" enctype="multipart/form-data">
        @csrf
        <textarea name="list" rows="6" placeholder="Charles Muhindo, S.1, 2027-014">{{ old('list') }}</textarea>
        <p>Or upload a CSV file: <input type="file" name="file" accept=".csv,.txt"></p>
        <p><label><input type="checkbox" name="consent" value="1" required> The school has parents' or guardians' consent to register these students.</label></p>
        <button>Create accounts</button>
    </form>
</section>
<section>
    <h2>Add a teacher</h2>
    <form method="post" action="/school/teachers">@csrf
        <input name="name" placeholder="Name" required><input type="email" name="email" placeholder="Email" required><button>Add teacher</button>
    </form>
</section>
@foreach (['Teachers' => $teachers, 'Students' => $students] as $heading => $list)
<section>
    <h2>{{ $heading }} ({{ $list->count() }})</h2>
    <table>
        @foreach ($list as $m)
            <tr>
                <td>@if ($m->role === 'student') <a href="/students/{{ $m->id }}">{{ $m->name }}</a> @else {{ $m->name }} @endif</td>
                <td>{{ $m->class_level }}</td><td>{{ $m->username ?? $m->email }}</td>
                <td>
                    @if ($m->username || $m->must_change_password)
                        <form method="post" action="/school/members/{{ $m->id }}/password">@csrf<button>New password</button></form>
                    @endif
                    <form method="post" action="/school/members/{{ $m->id }}">@csrf<button name="approve" value="0">Remove</button></form>
                </td>
            </tr>
        @endforeach
    </table>
</section>
@endforeach
@endsection
