@extends('layout')

@section('content')
<section>
    <h1>Which class is this course for?</h1>
    <p>Study area: <strong>{{ $topic }}</strong></p>
    <form method="post" action="/courses">
        @csrf
        <input type="hidden" name="topic" value="{{ $topic }}">
        <p><label>Class (change it if you want another level)<br><input name="level" value="{{ $level }}" maxlength="30" required></label></p>
        <button>Generate course</button> <a href="/learn">Cancel</a>
    </form>
</section>
@endsection
