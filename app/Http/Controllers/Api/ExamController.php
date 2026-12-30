<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExamHall;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(private ExamHall $hall) {}

    public function index(Request $request)
    {
        return $this->hall->papers($request->user());
    }

    public function start(Request $request, int $id)
    {
        $this->hall->start($request->user(), $id);

        return $this->hall->view($request->user(), $id);
    }

    public function show(Request $request, int $id)
    {
        return $this->hall->view($request->user(), $id);
    }

    public function save(Request $request, int $id)
    {
        $this->hall->save($request->user(), $id, $this->answers($request));

        return response()->noContent();
    }

    public function submit(Request $request, int $id)
    {
        $attempt = $this->hall->attempt($request->user(), $id);
        if ($attempt->open()) {
            $attempt = $this->hall->save($request->user(), $id, $this->answers($request));
        }
        $this->hall->finish($attempt);

        return $this->hall->view($request->user(), $id);
    }

    public function leaderboard(Request $request)
    {
        $filters = $request->validate([
            'period' => 'nullable|in:day,week,month,term,all',
            'scope' => 'nullable|in:all,school',
            'level' => 'nullable|string|max:30',
            'subject' => 'nullable|string|max:60',
        ]);

        return $this->hall->leaderboard($request->user(), $filters);
    }

    public function visibility(Request $request)
    {
        $hidden = $request->validate(['hidden' => 'required|boolean'])['hidden'];
        $request->user()->forceFill(['leaderboard_hidden' => $hidden])->save();

        return response()->noContent();
    }

    private function answers(Request $request): array
    {
        return $request->validate(['answers' => 'nullable|array|max:100', 'answers.*' => 'nullable|string|max:500'])['answers'] ?? [];
    }
}
