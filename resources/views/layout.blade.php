<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @yield('head')
    <title>BrainShare</title>
    {{-- All styles are inline: nothing is loaded from other sites, which saves a lab's bandwidth. --}}
    <style>
        body { font-family: system-ui, "Segoe UI", sans-serif; margin: 0; color: #14231f; background: #f4f7f6; line-height: 1.5; }
        header { background: #0b5d4b; color: #fff; padding: 10px 16px; display: flex; flex-wrap: wrap; gap: 16px; align-items: center; }
        header a { color: #fff; }
        header form { margin: 0 0 0 auto; }
        header button { background: #fff; color: #0b5d4b; }
        main { max-width: 860px; margin: 0 auto; padding: 16px; }
        h1, h2, h3 { color: #0b5d4b; line-height: 1.25; }
        section { background: #fff; border: 1px solid #d5e0dc; border-radius: 8px; padding: 16px; margin-bottom: 16px; overflow-x: auto; }
        input, textarea, select, button { font: inherit; padding: 8px; margin: 4px 0; box-sizing: border-box; }
        input:not([type=radio]):not([type=file]), textarea { width: 100%; max-width: 520px; border: 1px solid #9db3ac; border-radius: 6px; }
        textarea { max-width: 100%; }
        button { background: #0b5d4b; color: #fff; border: 0; border-radius: 6px; cursor: pointer; padding: 8px 16px; }
        button:disabled { opacity: .6; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; padding: 6px; border-bottom: 1px solid #e3ebe8; vertical-align: top; }
        fieldset { border: 0; padding: 0; margin: 0 0 12px; }
        .mine { background: #e2f1ec; }
        .source { color: #52655f; font-size: .85em; }
        .error { color: #a12622; }
        @media print { header, button, .noprint { display: none; } body { background: #fff; } section { border: 0; } }
    </style>
</head>
<body>
<header>
    <strong>BrainShare</strong>
    @auth
        @php $role = auth()->user()->role; @endphp
        @if ($role === 'student')
            <a href="/learn">Learn</a> <a href="/chat">Ask</a> <a href="/exams">Exam centre</a>
        @elseif ($role === 'parent')
            <a href="/students">My children</a>
        @elseif ($role === 'teacher')
            <a href="/students">My students</a> <a href="/create">My courses</a> <a href="/author/books">My books</a>
        @elseif ($role === 'author')
            <a href="/author/books">My books</a>
        @elseif ($role === 'school_admin')
            <a href="/school">My school</a> <a href="/create">School courses</a> <a href="/earnings">Earnings</a>
        @else
            <a href="/admin">Admin</a> <a href="/create">Curriculum</a> <a href="/admin/exams">Daily papers</a>
            <a href="/admin/papers">Past papers</a> <a href="/admin/awards">Prizes</a>
        @endif
        <a href="/market">Marketplace</a> <a href="/library">Library</a> <a href="/papers">Past papers</a>
        <a href="/leaderboard">Leaderboard</a>
        @if ($role !== 'admin') <a href="/store">Store</a> @endif
        <a href="/account">Account</a>
        <form method="post" action="/logout">@csrf<span>{{ auth()->user()->name }}</span> <button>Sign out</button></form>
    @endauth
</header>
<main>
    @if (session('status')) <p><strong>{{ session('status') }}</strong></p> @endif
    @foreach ($errors->all() as $error) <p class="error">{{ $error }}</p> @endforeach
    @auth @if (auth()->user()->must_change_password)
        <p class="error">You are using a temporary password. <a href="/account">Change it now.</a></p>
    @endif @endauth
    @yield('content')
</main>
<script>
    // Stops double clicks sending (and paying for) the same question twice.
    document.addEventListener('submit', function (e) {
        var button = e.submitter;
        setTimeout(function () {
            e.target.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            if (button) { button.textContent = 'Please wait…'; }
        }, 0);
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { location.reload(); } });
</script>
</body>
</html>
