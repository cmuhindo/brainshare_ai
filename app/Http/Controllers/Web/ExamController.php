<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\ExamController as Exams;
use App\Http\Controllers\Controller;
use App\Models\ExamSubject;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(private Exams $exams) {}

    public function index(Request $request)
    {
        return view('exams.index', ['papers' => $this->exams->index($request)]);
    }

    public function start(Request $request, int $id)
    {
        $this->exams->start($request, $id);

        return redirect("/exams/{$id}");
    }

    public function show(Request $request, int $id)
    {
        return view('exams.show', ['exam' => $this->exams->show($request, $id)]);
    }

    public function save(Request $request, int $id)
    {
        return $this->exams->save($request, $id);
    }

    public function submit(Request $request, int $id)
    {
        $this->exams->submit($request, $id);

        return redirect("/exams/{$id}")->with('status', 'Your answers are in.');
    }

    public function leaderboard(Request $request)
    {
        return view('exams.leaderboard', [
            'rows' => $this->exams->leaderboard($request),
            'subjects' => ExamSubject::orderBy('subject')->distinct()->pluck('subject'),
            'levels' => ExamSubject::orderBy('level')->distinct()->pluck('level'),
        ]);
    }

    public function visibility(Request $request)
    {
        $this->exams->visibility($request);

        return back()->with('status', 'Saved.');
    }
}
