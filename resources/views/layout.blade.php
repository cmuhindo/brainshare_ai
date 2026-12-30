<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0e6b54">
    @yield('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', 'BrainShare — Learn without limits')</title>
</head>
<body>
<header class="site-header" data-site-header>
    <a class="brand" href="{{ url('/') }}" aria-label="BrainShare home"><img class="brand-logo" src="{{ asset('images/brainshare_logo.png') }}" alt="">BrainShare</a>
    <button class="mobile-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" data-nav-toggle>☰</button>
    <nav class="site-nav" aria-label="Main navigation">
        @auth
            @php $role = auth()->user()->role; @endphp
            @if ($role === 'student')
                <a href="/learn">Learn</a><a href="/chat">Ask AI</a><a href="/exams">Exam centre</a>
            @elseif ($role === 'parent')
                <a href="/students">My children</a>
            @elseif ($role === 'teacher')
                <a href="/students">My students</a><a href="/create">My courses</a><a href="/author/books">My books</a>
            @elseif ($role === 'author')
                <a href="/author/books">My books</a>
            @elseif ($role === 'school_admin')
                <a href="/school">My school</a><a href="/create">School courses</a><a href="/earnings">Earnings</a>
            @else
                <a href="/admin">Admin</a><a href="/create">Curriculum</a><a href="/admin/exams">Daily papers</a>
            @endif
            <a href="/market">Marketplace</a><a href="/library">Library</a><a href="/leaderboard">Leaderboard</a>
        @else
            <a href="{{ url('/') }}#how-it-works">How it works</a>
            <a href="{{ url('/') }}#support">Remote learning</a>
            <a href="{{ url('/') }}#for-everyone">For everyone</a>
        @endauth
    </nav>
    <div class="header-actions">
        @auth
            <a class="btn btn-ghost" href="{{ url('/account') }}">Account</a>
            <form method="post" action="{{ url('/logout') }}">@csrf<button class="btn btn-dark" type="submit">Sign out</button></form>
        @else
            <a class="btn btn-ghost" href="{{ route('login') }}">Sign in</a>
            <a class="btn btn-primary" href="{{ url('/register/student') }}">Get started</a>
        @endauth
    </div>
</header>

@if (session('status')) <div class="container"><p class="notice">{{ session('status') }}</p></div> @endif
@foreach ($errors->all() as $error) <div class="container"><p class="error">{{ $error }}</p></div> @endforeach
@auth
    @if (auth()->user()->must_change_password)
        <div class="container"><p class="error">You are using a temporary password. <a href="/account">Change it now.</a></p></div>
    @endif
@endauth

<main class="{{ request()->is('/') ? '' : 'app-main' }}">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-row">
        <a class="brand" href="{{ url('/') }}"><img class="brand-logo" src="{{ asset('images/brainshare_logo.png') }}" alt="">BrainShare</a>
        <div class="footer-links">
            <a href="https://wa.me/256200911937" target="_blank" rel="noopener">WhatsApp chatbot</a>
            <a href="tel:+256200911937">Voice agent: +256 200 911 937</a>
            <span>AI-powered learning for every student</span>
        </div>
    </div>
</footer>

<script>
    document.addEventListener('submit', function (event) {
        var button = event.submitter;
        setTimeout(function () {
            event.target.querySelectorAll('button').forEach(function (item) { item.disabled = true; });
            if (button && button.type !== 'button') button.textContent = 'Please wait…';
        }, 0);
    });
    window.addEventListener('pageshow', function (event) { if (event.persisted) window.location.reload(); });
</script>
</body>
</html>
