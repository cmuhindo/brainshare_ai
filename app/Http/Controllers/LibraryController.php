<?php

namespace App\Http\Controllers;

use App\Jobs\PreparePdf;
use App\Models\LibraryBook;
use App\Services\Access;
use App\Services\PageImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The reading library. Readers see page pictures only; authors see their sales. */
class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $books = LibraryBook::with('author:id,name')->whereNotNull('published_at')->where('status', 'ready')
            ->latest('published_at')->limit(200)->get()->map(fn (LibraryBook $b) => [
                'id' => $b->id, 'title' => $b->title, 'author' => $b->author->name, 'subject' => $b->subject,
                'level' => $b->level, 'description' => $b->description, 'price' => $b->price, 'pages' => $b->pages,
                'can_read' => Access::canRead($user, $b), 'owned' => Access::ownsBook($user, $b),
            ])->all();

        return $request->is('api/*') ? $books : view('library.index', ['books' => $books]);
    }

    public function read(Request $request, int $id)
    {
        $book = $this->readable($request, $id);

        return view('library.reader', [
            'title' => $book->title, 'pages' => $book->pages, 'base' => "/library/{$book->id}",
            'page' => max(1, min($book->pages, (int) $request->query('page', 1))),
        ]);
    }

    public function page(Request $request, PageImages $images, int $id, int $page)
    {
        $user = $request->user();
        $book = $this->readable($request, $id);
        abort_unless($page >= 1 && $page <= $book->pages, 404);

        // Pages opened on a pass count towards the author's share.
        if ($book->price > 0 && ! Access::ownsBook($user, $book)) {
            DB::table('page_reads')->insertOrIgnore([
                'user_id' => $user->id, 'library_book_id' => $book->id, 'page' => $page,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return $images->response($book->path, $page, "{$user->name} #{$user->id}");
    }

    public function mine(Request $request)
    {
        $books = LibraryBook::where('author_id', $request->user()->id)->latest()->get();
        // Buyers' first names only: authors don't need contact details.
        $sales = DB::table('book_purchases as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereIn('p.library_book_id', $books->pluck('id'))->orderByDesc('p.created_at')
            ->get(['p.library_book_id as book', 'u.name', 'p.created_at'])->groupBy('book');

        return view('library.mine', ['books' => $books, 'sales' => $sales]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'subject' => 'nullable|string|max:60',
            'level' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|integer|min:0|max:5000000',
            'pdf' => 'required|file|mimes:pdf|max:51200',
            'rights' => 'accepted',
        ]);
        $book = LibraryBook::create([
            ...collect($data)->except('pdf', 'rights')->all(),
            'author_id' => $request->user()->id,
            'path' => $request->file('pdf')->store('library'),
        ]);
        PreparePdf::dispatch($book);

        return back()->with('status', 'Uploaded. You can publish it once it shows as ready.');
    }

    public function publish(Request $request, int $id)
    {
        $book = LibraryBook::where('author_id', $request->user()->id)->findOrFail($id);
        $price = $request->validate(['price' => 'required|integer|min:0|max:5000000'])['price'];

        if ($request->boolean('publish')) {
            abort_unless($request->user()->canPublish(), 403, 'BrainShare has not verified your account yet.');
            abort_unless($book->status === 'ready', 422, 'The book is not ready.');
        }
        $book->update(['price' => $price, 'published_at' => $request->boolean('publish') ? now() : null]);

        return back()->with('status', 'Saved.');
    }

    private function readable(Request $request, int $id): LibraryBook
    {
        $book = LibraryBook::findOrFail($id);
        abort_unless(Access::canRead($request->user(), $book), 403, 'Buy this book or a library pass to read it.');

        return $book;
    }
}
