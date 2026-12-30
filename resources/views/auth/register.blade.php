@extends('layout')
@section('title', 'Create your '.$role.' account — BrainShare')
@section('content')
<div class="auth-shell"><section class="auth-card">
    <a class="brand" href="{{ url('/') }}"><img class="brand-logo" src="{{ asset('images/brainshare_logo.png') }}" alt="">BrainShare</a>
    <div class="eyebrow">Start learning</div><h1>Create your {{ $role }} account.</h1>
    <p class="helper">Set up your BrainShare profile and get closer to the learning resources you need.</p>
    <form method="post" action="/register/{{ $role }}" autocomplete="off">@csrf
        <p><label for="name">Full name</label><input id="name" name="name" value="{{ old('name') }}" required></p>
        <p><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required></p>
        <p><label for="password">Password <span class="helper">(8 or more characters)</span></label><input id="password" type="password" name="password" minlength="8" required></p>
        <p><label for="password_confirmation">Password again</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required></p>
        @if ($role === 'student') <p><label for="class_level">Class, e.g. S.1</label><input id="class_level" name="class_level" value="{{ old('class_level') }}" required></p> @endif
        @if ($role === 'student' || $role === 'teacher')
            <p><label for="school_code">School code, if your school is on BrainShare</label><input id="school_code" name="school_code" value="{{ old('school_code') }}"></p>
            <p><label for="school">Otherwise, your school's name</label><input id="school" name="school" value="{{ old('school') }}"></p>
        @endif
        <p><label for="district">District, e.g. Kasese</label><input id="district" name="district" value="{{ old('district') }}" required></p>
        <p><label for="country">Country</label><input id="country" name="country" value="{{ old('country', 'Uganda') }}" required></p>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Create account <span aria-hidden="true">→</span></button></div>
    </form>
    <p class="helper"><a href="/login">I already have an account</a></p>
</section></div>
@endsection
