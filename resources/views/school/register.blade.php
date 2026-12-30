@extends('layout')

@section('content')
<section>
    <h1>Register a school</h1>
    <form method="post" action="/register-school" autocomplete="off">
        @csrf
        <input name="school_name" value="{{ old('school_name') }}" placeholder="School name" required>
        <input name="district" value="{{ old('district') }}" placeholder="District" required>
        <input name="country" value="{{ old('country', 'Uganda') }}" placeholder="Country" required>
        <h2>School administrator</h2>
        <input name="name" value="{{ old('name') }}" placeholder="Your name" required>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required>
        <input type="password" name="password" minlength="8" placeholder="Password" required>
        <input type="password" name="password_confirmation" minlength="8" placeholder="Password again" required>
        <button>Register school</button>
    </form>
</section>
@endsection
