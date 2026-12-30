@extends('layout')

@section('content')
<section>
    @foreach ($counts as $role => $total) {{ ucfirst(str_replace('_', ' ', $role)) }}: {{ $total }}. @endforeach
</section>
<section>
    <h2>Schools to approve</h2>
    @forelse ($schools as $school)
        <form method="post" action="/admin/schools/{{ $school->id }}/approve">@csrf {{ $school->name }}, {{ $school->district }} <button>Approve</button></form>
    @empty
        <p>None.</p>
    @endforelse
    <h2>Teachers and authors to verify</h2>
    <p>Verified people can publish and sell.</p>
    @forelse ($creators as $user)
        <form method="post" action="/admin/users/{{ $user->id }}/verify">@csrf {{ $user->name }} ({{ $user->role }}, {{ $user->email }}) <button>Verify</button></form>
    @empty
        <p>None.</p>
    @endforelse
</section>
<section>
    <h2>Payments to confirm</h2>
    <p>Approve only after you see the money in the mobile money account.</p>
    @forelse ($payments as $p)
        <form method="post" action="/admin/payments/{{ $p->id }}">
            @csrf {{ $p->user->name }}: {{ number_format($p->amount) }}, transaction {{ $p->note }}
            <button name="approve" value="1">Received</button> <button name="approve" value="0">Reject</button>
        </form>
    @empty
        <p>None.</p>
    @endforelse
</section>
<section>
    <h2>Owed to sellers</h2>
    @forelse ($owed as $row)
        <form method="post" action="/admin/payouts">
            @csrf {{ $row['name'] }}: {{ number_format($row['balance']) }}
            <input type="hidden" name="who" value="{{ $row['who'] }}">
            <input type="number" name="amount" max="{{ $row['balance'] }}" value="{{ $row['balance'] }}" required>
            <input name="note" placeholder="Transaction ID" required><button>Record payout</button>
        </form>
    @empty
        <p>Nothing owed.</p>
    @endforelse
    <form method="post" action="/admin/library-pool">@csrf<button>Share library pass money between authors</button></form>
</section>
<section>
    <h2>Content hub (the AI's source books)</h2>
    <form method="post" action="/admin/books" enctype="multipart/form-data">
        @csrf
        <input name="title" placeholder="Title" required><input name="subject" placeholder="Subject">
        <input name="level" placeholder="Level, e.g. S.1"><input type="file" name="pdf" accept="application/pdf" required>
        <button>Upload PDF</button>
    </form>
    <table>
        <tr><th>Title</th><th>Level</th><th>Status</th><th>Passages</th><th></th></tr>
        @foreach ($books as $book)
            <tr><td>{{ $book->title }}</td><td>{{ $book->level }}</td><td>{{ $book->status }} <span class="error">{{ $book->error }}</span></td>
                <td>{{ $book->chunks_count }}</td>
                <td><form method="post" action="/admin/books/{{ $book->id }}">@csrf @method('DELETE')<button>Remove</button></form></td></tr>
        @endforeach
    </table>
</section>
<section>
    <h2>Published on the marketplace</h2>
    @foreach ($courses as $c)
        <form method="post" action="/admin/unpublish/course/{{ $c->id }}">@csrf Course: {{ $c->topic }} <button>Take down</button></form>
    @endforeach
    @foreach ($library as $b)
        <form method="post" action="/admin/unpublish/book/{{ $b->id }}">@csrf Book: {{ $b->title }} <button>Take down</button></form>
    @endforeach
</section>
@endsection
