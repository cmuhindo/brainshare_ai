@extends('layout')

@section('content')
<section>
    <h1>Sign-in slips</h1>
    <p><strong>Print these now (Ctrl+P). The passwords are not shown again.</strong> <a class="noprint" href="/school">Back to my school</a></p>
    @foreach ($problems ?? [] as $problem) <p class="error">{{ $problem }}</p> @endforeach
    <table>
        <tr><th>Name</th><th>Sign in with</th><th>Temporary password</th></tr>
        @foreach ($slips as [$name, $login, $password])
            <tr><td>{{ $name }}</td><td>{{ $login }}</td><td><code>{{ $password }}</code></td></tr>
        @endforeach
    </table>
</section>
@endsection
