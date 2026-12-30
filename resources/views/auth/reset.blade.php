@extends('layout')

@section('content')
<section>
    <h1>Choose a new password</h1>
    <form method="post" action="/reset-password" autocomplete="off">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <p><label>Email<br><input type="email" name="email" value="{{ old('email', $email) }}" required></label></p>
        <p><label>New password (8 or more characters)<br><input type="password" name="password" minlength="8" required></label></p>
        <p><label>New password again<br><input type="password" name="password_confirmation" minlength="8" required></label></p>
        <button>Change password</button>
    </form>
    <p><a href="/forgot-password">Ask for a new link</a></p>
</section>
@endsection
