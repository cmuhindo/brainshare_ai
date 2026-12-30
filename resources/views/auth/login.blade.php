@extends('layout')
@section('title', 'Sign in — BrainShare')
@section('content')
<div class="auth-shell"><section class="auth-card">
    <a class="brand" href="{{ url('/') }}"><img class="brand-logo" src="{{ asset('images/brainshare_logo.png') }}" alt="">BrainShare</a>
    <div class="eyebrow">Welcome back</div><h1>Continue your learning journey.</h1>
    <p class="helper">Sign in to access your courses, library, exams and AI study companion.</p>
    <form method="post" action="/login" autocomplete="off">@csrf
        <p><label for="login">Email or student ID</label><input id="login" name="login" value="{{ old('login') }}" required autofocus></p>
        <p><label for="password">Password</label><input id="password" type="password" name="password" required></p>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Sign in <span aria-hidden="true">→</span></button></div>
    </form>
    <p class="helper"><a href="/forgot-password">Forgot your password?</a></p><p class="helper">New to BrainShare? Choose an account type:</p>
    <div class="role-links"><a href="/register/student">Student</a><a href="/register/parent">Parent</a><a href="/register/teacher">Teacher</a><a href="/register/author">Author</a><a href="/register-school">School</a></div>
    <p class="helper">On a shared computer, always sign out when you finish.</p>
</section></div>
@endsection
