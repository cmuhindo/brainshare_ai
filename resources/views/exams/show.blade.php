@extends('layout')

@section('content')
<h1>{{ $exam['subject'] }}</h1>

@if ($exam['state'] === 'waiting')
    <section>Your answers are in. Results appear after {{ $exam['closes'] }}, once they are marked.</section>
@elseif ($exam['state'] === 'results')
    <section><strong>You scored {{ $exam['score'] }} out of {{ $exam['total'] }}.</strong> <a href="/leaderboard">See the leaderboard</a></section>
    @foreach ($exam['questions'] as $i => $q)
        <section>
            <p>{{ $i + 1 }}. {{ $q['question'] }}</p>
            @php $mine = $q['type'] === 'choice' ? (collect($q['options'])->firstWhere('value', $q['given'])['text'] ?? '') : $q['given']; @endphp
            <p>Your answer: {{ $mine !== '' ? $mine : 'none' }} ({{ $q['right'] ? 'correct' : 'not correct' }})<br>
                Answer: {{ $q['answer'] }}<br>{{ $q['explanation'] }}</p>
        </section>
    @endforeach
@else
    <p style="position: sticky; top: 0; background: #fff3cd; padding: 8px;">
        Time left: <strong id="clock" data-seconds="{{ $exam['seconds_left'] }}"></strong>. <span id="saved"></span>
    </p>
    <form id="paper" method="post" action="/exams/{{ $exam['id'] }}/submit">
        @csrf
        @foreach ($exam['questions'] as $i => $q)
            <section>
                <p>{{ $i + 1 }}. {{ $q['question'] }}</p>
                @if ($q['type'] === 'choice')
                    @foreach ($q['options'] as $option)
                        <label><input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $option['value'] }}"
                            @checked($q['given'] === $option['value'])> {{ $option['text'] }}</label><br>
                    @endforeach
                @else
                    <input name="answers[{{ $q['id'] }}]" value="{{ $q['given'] }}" maxlength="500" autocomplete="off" placeholder="Type your answer">
                @endif
            </section>
        @endforeach
        <button>Submit my exam</button>
    </form>
    <script>
        (function () {
            var form = document.getElementById('paper'), clock = document.getElementById('clock');
            var end = Date.now() + clock.dataset.seconds * 1000, timer, sent = false;
            function save() {
                fetch('/exams/{{ $exam['id'] }}/save', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
                    .then(function (r) { document.getElementById('saved').textContent = r.ok ? 'Saved.' : 'Not saved.'; })
                    .catch(function () { document.getElementById('saved').textContent = 'No connection. Keep working.'; });
            }
            form.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(save, 1500); });
            // Pressing Enter in a typed answer must not hand in the whole paper.
            form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); } });
            setInterval(save, 60000);
            setInterval(function () {
                var left = Math.max(0, Math.round((end - Date.now()) / 1000));
                clock.textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
                if (left === 0 && !sent) { sent = true; form.submit(); }
            }, 1000);
        })();
    </script>
@endif
@endsection
