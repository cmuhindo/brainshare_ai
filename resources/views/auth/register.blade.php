@extends('layout')

@section('content')
<section>
    <h1>New {{ $role }} account</h1>
    <form method="post" action="/register/{{ $role }}" autocomplete="off">
        @csrf
        <p><label>Full name<br><input name="name" value="{{ old('name') }}" required></label></p>
        <p><label>Email<br><input type="email" name="email" value="{{ old('email') }}" required></label></p>
        <p><label>Password (8 or more characters)<br><input type="password" name="password" minlength="8" required></label></p>
        <p><label>Password again<br><input type="password" name="password_confirmation" minlength="8" required></label></p>
        @if ($role === 'student')
            <p><label>Class, e.g. S.1<br><input name="class_level" value="{{ old('class_level') }}" required></label></p>
        @endif
        @if ($role === 'student' || $role === 'teacher')
            <p><label>School code, if your school is on BrainShare<br><input name="school_code" value="{{ old('school_code') }}"></label></p>
            <p><label>Otherwise, your school's name<br><input name="school" value="{{ old('school') }}"></label></p>
        @endif
        <p><label>District, e.g. Kasese<br><input name="district" value="{{ old('district') }}" required></label></p>
        <p><label>Country<br><input name="country" value="{{ old('country', 'Uganda') }}" required></label></p>
        <button>Create account</button>
    </form>
    <p><a href="/login">I already have an account</a></p>
</section>
@endsection
