@extends('layout')

@section('content')
<section>
    <h1>Leaderboard</h1>
    <form method="get" action="/leaderboard">
        <select name="period">
            @foreach (['day' => 'Since yesterday', 'week' => 'Past 7 days', 'month' => 'This month', 'term' => 'This term', 'all' => 'All time'] as $value => $label)
                <option value="{{ $value }}" @selected(request('period', 'month') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="level">
            <option value="">All classes</option>
            @foreach ($levels as $level) <option @selected(request('level') === $level)>{{ $level }}</option> @endforeach
        </select>
        <select name="subject">
            <option value="">All subjects</option>
            @foreach ($subjects as $subject) <option @selected(request('subject') === $subject)>{{ $subject }}</option> @endforeach
        </select>
        @if (auth()->user()->school)
            <select name="scope">
                <option value="all">All schools</option>
                <option value="school" @selected(request('scope') === 'school')>My school</option>
            </select>
        @endif
        <button>Show</button>
    </form>
    <p class="source">Points are your percentage on each paper, added up. Ties go to the faster student.</p>
    <table>
        <tr><th>#</th><th>Student</th><th>School</th><th>Papers</th><th>Average</th><th>Points</th></tr>
        @forelse ($rows as $row)
            <tr @class(['mine' => $row['you']])>
                <td>{{ $row['rank'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['school'] }}</td>
                <td>{{ $row['papers'] }}</td><td>{{ $row['average'] }}%</td><td>{{ $row['points'] }}</td>
            </tr>
        @empty
            <tr><td colspan="6">No results yet.</td></tr>
        @endforelse
    </table>
</section>
@endsection
