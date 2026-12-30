@extends('layout')

@section('content')
<section>
    <h1>My account</h1>
    <p>{{ $user->name }} @if ($user->username) (student ID {{ $user->username }}) @endif</p>
    <form method="post" action="/account/password">
        @csrf
        <h2>Change password</h2>
        <input type="password" name="current" placeholder="Current password" required>
        <input type="password" name="password" placeholder="New password" minlength="8" required>
        <input type="password" name="password_confirmation" placeholder="New password again" minlength="8" required>
        <button>Change password</button>
    </form>
    <form method="post" action="/account/email">
        @csrf
        <h2>Email</h2>
        <input type="email" name="email" value="{{ $user->email }}" placeholder="Your email" required>
        <input type="password" name="current" placeholder="Current password" required>
        <button>Save email</button>
    </form>
</section>
@if (in_array($user->role, ['teacher', 'author']))
<section>
    <h2>Public profile</h2>
    @if ($user->public_profile)
        <p>{{ url('/teachers/'.$user->public_id.'/'.\Illuminate\Support\Str::slug($user->name)) }}</p>
    @endif
    @unless ($user->canPublish()) <p>It appears once BrainShare verifies you.</p> @endunless
    <form method="post" action="/account/profile">
        @csrf
        <button name="public" value="{{ $user->public_profile ? 0 : 1 }}">{{ $user->public_profile ? 'Hide my profile' : 'Make my profile public' }}</button>
    </form>
</section>
@endif
@if ($user->role === 'student')
<section>
    <h2>Public profile</h2>
    <p>{{ $user->public_profile ? url('/students/'.$user->public_id.'/me') : 'Off. A linked parent can switch it on.' }}</p>
</section>
@endif
@endsection
