@extends('layout')

@section('content')
<section>
    <h1>Forgot your password?</h1>
    <form method="post" action="/forgot-password" autocomplete="off">
        @csrf
        <p><label>Your account email<br><input type="email" name="email" required></label></p>
        <button>Send me a reset link</button>
    </form>
    <p class="source">On a shared computer, sign out of your email too when you finish.</p>
    <p><a href="/login">Back to sign in</a></p>
</section>
@endsection
