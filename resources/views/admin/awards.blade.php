@extends('layout')

@section('content')
<section>
    <h1>Prizes and credits</h1>
    <form method="post" action="/admin/awards">
        @csrf
        <input name="who" placeholder="Number from the list, email or student ID" required>
        <input name="title" placeholder="Prize, e.g. Term 1 top student" required>
        <input name="sponsor" placeholder="Sponsor">
        <input type="number" name="credits" value="0" min="0" required>
        <button>Award</button>
    </form>
    <p>Check a winner in person before giving a prize.</p>
    <p><a href="/admin/awards?period=month">This month</a> | <a href="/admin/awards?period=term">This term</a></p>
    <table>
        <tr><th>#</th><th>Number</th><th>Student</th><th>School</th><th>Points</th></tr>
        @foreach ($rows as $r)
            <tr><td>{{ $r['rank'] }}</td><td>{{ $r['id'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['school'] }}</td><td>{{ $r['points'] }}</td></tr>
        @endforeach
    </table>
</section>
@endsection
