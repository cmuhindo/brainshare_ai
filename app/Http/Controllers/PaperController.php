<?php

namespace App\Http\Controllers;

use App\Jobs\PreparePdf;
use App\Models\PastPaper;
use App\Services\PageImages;
use App\Services\Tutor;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaperController extends Controller
{
    public function index(Request $request)
    {
        $papers = $this->published()->orderByDesc('year')->orderBy('subject')
            ->get(['id', 'board', 'subject', 'level', 'year'])->toArray();

        return $request->is('api/*') ? $papers : view('papers.index', ['papers' => $papers]);
    }

    public function show(Request $request, int $id)
    {
        $paper = $this->published()->findOrFail($id);
        $reviews = DB::table('paper_reviews')->where('user_id', $request->user()->id)->where('past_paper_id', $id)
            ->orderBy('id')->get(['question', 'mode', 'answer', 'feedback'])->keyBy('question');
        $data = [
            ...$paper->only('id', 'board', 'subject', 'level', 'year', 'pages'),
            'questions' => collect($paper->questions)->values()->map(fn ($q, $i) => [
                ...$q, 'answer' => $reviews->get($i)?->answer, 'feedback' => $reviews->get($i)?->feedback,
            ])->all(),
        ];

        return $request->is('api/*') ? $data : view('papers.show', ['paper' => $data]);
    }

    public function page(Request $request, PageImages $images, int $id, int $page)
    {
        $paper = $this->published()->findOrFail($id);
        abort_unless($page >= 1 && $page <= $paper->pages, 404);

        return $images->response($paper->path, $page, "{$request->user()->name} #{$request->user()->id}");
    }

    /** "guide" gives hints; "mark" reviews the student's own answer. Each costs AI credit. */
    public function help(Request $request, Tutor $tutor, Wallet $wallet, int $id, int $question)
    {
        $data = $request->validate(['mode' => 'required|in:guide,mark', 'answer' => 'required_if:mode,mark|nullable|string|max:5000']);
        $paper = $this->published()->findOrFail($id);
        $q = $paper->questions[$question] ?? abort(404);

        $feedback = $wallet->spend($request->user(), config('brainshare.costs.paper'),
            fn () => $tutor->paperHelp($q, $paper->level, $data['mode'], $data['answer'] ?? ''));

        DB::table('paper_reviews')->insert([
            'user_id' => $request->user()->id, 'past_paper_id' => $id, 'question' => $question, 'mode' => $data['mode'],
            'answer' => $data['answer'] ?? null, 'feedback' => $feedback, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $request->is('api/*') ? ['feedback' => $feedback] : redirect("/papers/{$id}#q{$question}");
    }

    // BrainShare admin

    public function manage()
    {
        return view('admin.papers', ['papers' => PastPaper::latest()->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'board' => 'required|string|max:80', 'subject' => 'required|string|max:60', 'level' => 'required|string|max:30',
            'year' => 'required|integer|min:1950|max:2100', 'pdf' => 'required|file|mimes:pdf|max:20480',
            'permission' => 'accepted',
        ]);
        $paper = PastPaper::create([
            ...collect($data)->except('pdf', 'permission')->all(), 'path' => $request->file('pdf')->store('papers'),
        ]);
        PreparePdf::dispatch($paper);

        return back()->with('status', 'Uploaded. Check the questions before publishing.');
    }

    public function publish(PastPaper $paper)
    {
        abort_unless($paper->status === 'ready', 422, 'Not ready.');
        $paper->update(['published_at' => $paper->published_at ? null : now()]);

        return back();
    }

    public function destroy(PastPaper $paper)
    {
        Storage::delete($paper->path);
        $paper->delete();

        return back();
    }

    private function published()
    {
        return PastPaper::whereNotNull('published_at')->where('status', 'ready');
    }
}
