@extends('layout')

@section('content')
<section>
    <h1>My books</h1>
    <p><a href="/earnings">See my earnings</a></p>
    <form method="post" action="/author/books" enctype="multipart/form-data">
        @csrf
        <input name="title" placeholder="Title" required>
        <input name="subject" placeholder="Subject">
        <input name="level" placeholder="Class">
        <textarea name="description" placeholder="What the book covers"></textarea>
        <input type="number" name="price" min="0" value="0" placeholder="Price (0 is free)" required>
        <input type="file" name="pdf" accept="application/pdf" required>
        <p><label><input type="checkbox" name="rights" value="1" required> I wrote this or hold the right to sell it.</label></p>
        <button>Upload</button>
    </form>
</section>
@foreach ($books as $book)
    <section>
        <h3>{{ $book->title }}</h3>
        <p>{{ $book->status }}, {{ $book->pages }} pages, {{ $book->published_at ? 'published' : 'not published' }}.
            <a href="/library/{{ $book->id }}">Preview</a></p>
        <form method="post" action="/author/books/{{ $book->id }}">
            @csrf
            <input type="number" name="price" min="0" value="{{ $book->price }}" required>
            <button name="publish" value="1">{{ $book->published_at ? 'Save price' : 'Publish' }}</button>
            @if ($book->published_at) <button name="publish" value="0">Unpublish</button> @endif
        </form>
        @php $list = $sales[$book->id] ?? collect(); @endphp
        <p><strong>{{ $list->count() }} sold.</strong></p>
        @foreach ($list->take(50) as $sale) <div class="source">{{ \Illuminate\Support\Str::before($sale->name.' ', ' ') }}, {{ substr($sale->created_at, 0, 10) }}</div> @endforeach
    </section>
@endforeach
@endsection
