@extends('layout')

@section('content')
<section>
    <h1>Exam centre</h1>
    <p>A new paper every day. Once you start, the clock does not stop, even if you close the page.
        Results and rankings appear after the paper closes.</p>
    @forelse ($papers as $paper)
        <p>
            <strong>{{ $paper['subject'] }}</strong>, {{ $paper['day'] }} ({{ $paper['minutes'] }} minutes, closes {{ $paper['closes'] }})
            @if ($paper['state'] === 'start')
                <form method="post" action="/exams/{{ $paper['id'] }}/start">@csrf<button>Start now</button></form>
            @elseif ($paper['state'] === 'not open yet')
                <br>Opens {{ $paper['opens'] }}
            @else
                <br><a href="/exams/{{ $paper['id'] }}">{{ ['continue' => 'Continue', 'submitted' => 'Submitted', 'results' => 'See results'][$paper['state']] }}</a>
            @endif
        </p>
    @empty
        <p>There is no paper for your class yet.</p>
    @endforelse
</section>
@php $awards = \Illuminate\Support\Facades\DB::table('awards')->where('user_id', auth()->id())->latest()->get(); @endphp
@if ($awards->isNotEmpty())
<section>
    <h2>My prizes</h2>
    @foreach ($awards as $a) <p>{{ $a->title }} @if ($a->sponsor) from {{ $a->sponsor }} @endif @if ($a->credits) ({{ $a->credits }} AI credits) @endif</p> @endforeach
</section>
@endif
<section>
    <form method="post" action="/leaderboard/visibility">
        @csrf
        <input type="hidden" name="hidden" value="{{ auth()->user()->leaderboard_hidden ? 0 : 1 }}">
        <p>Your name on the leaderboard is <strong>{{ auth()->user()->leaderboard_hidden ? 'hidden' : 'shown' }}</strong>.</p>
        <button>{{ auth()->user()->leaderboard_hidden ? 'Show my name' : 'Hide my name' }}</button>
    </form>
</section>
@endsection
