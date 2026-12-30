@extends('layout')

@section('content')
<section>
    <h1>Sign in</h1>
    <form method="post" action="/login" autocomplete="off">
        @csrf
        <p><label>Email or student ID<br><input name="login" value="{{ old('login') }}" required></label></p>
        <p><label>Password<br><input type="password" name="password" required></label></p>
        <button>Sign in</button>
    </form>
    <p><a href="/forgot-password">Forgot your password?</a></p>
    <p>New here? Create a <a href="/register/student">student</a>, <a href="/register/parent">parent</a>
        <a href="/register/teacher">teacher</a> or <a href="/register/author">author</a> account,
        or <a href="/register-school">register a school</a>.</p>
    <p class="source">On a shared computer, always sign out when you finish.</p>
</section>
@endsection
