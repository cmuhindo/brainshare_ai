@extends('layout')

@section('content')
<section style="text-align:center">
    <h2>{{ $title }}</h2>
    <p>
        @if ($page > 1) <a href="{{ $base }}?page={{ $page - 1 }}">Previous</a> @endif
        Page {{ $page }} of {{ $pages }}
        @if ($page < $pages) <a href="{{ $base }}?page={{ $page + 1 }}">Next</a> @endif
    </p>
    <img src="{{ $base }}/pages/{{ $page }}" alt="Page {{ $page }}" style="max-width:100%" draggable="false" oncontextmenu="return false">
    <form method="get" action="{{ $base }}"><input type="number" name="page" min="1" max="{{ $pages }}" placeholder="Go to page"><button>Go</button></form>
</section>
@endsection
