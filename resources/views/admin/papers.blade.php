@extends('layout')

@section('content')
<section>
    <h1>Past papers</h1>
    <form method="post" action="/admin/papers" enctype="multipart/form-data">
        @csrf
        <input name="board" placeholder="Examination body" required><input name="subject" placeholder="Subject" required>
        <input name="level" placeholder="Class, e.g. S.4" required><input type="number" name="year" placeholder="Year" required>
        <input type="file" name="pdf" accept="application/pdf" required>
        <p><label><input type="checkbox" name="permission" value="1" required> We have written permission to publish this paper.</label></p>
        <button>Upload</button>
    </form>
</section>
@foreach ($papers as $paper)
    <section>
        <h3>{{ $paper->year }} {{ $paper->level }} {{ $paper->subject }} ({{ $paper->status }}, {{ $paper->published_at ? 'published' : 'hidden' }})</h3>
        <details><summary>Check {{ count($paper->questions ?? []) }} questions</summary>
            @foreach ($paper->questions ?? [] as $q) <p>{{ $q['number'] }}. {{ $q['text'] }} ({{ $q['marks'] }})</p> @endforeach
        </details>
        <form method="post" action="/admin/papers/{{ $paper->id }}/publish">@csrf<button>{{ $paper->published_at ? 'Hide' : 'Publish' }}</button></form>
        <form method="post" action="/admin/papers/{{ $paper->id }}">@csrf @method('DELETE')<button>Delete</button></form>
    </section>
@endforeach
@endsection
