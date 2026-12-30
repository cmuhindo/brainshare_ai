<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateLesson;
use App\Jobs\GenerateOutline;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Note;
use App\Services\Access;
use App\Services\Wallet;
use Illuminate\Support\Facades\DB;
use App\Services\Tutor;
use App\Support\Level;
use Illuminate\Http\Request;

/** Student-only endpoints. Every record is looked up through the signed-in student. */
class StudyController extends Controller
{
    /** Step before generating: tell the app which level we intend to use, so the student can confirm. */
    public function level(Request $request)
    {
        $data = $request->validate(['text' => 'required|string|max:255']);
        $typed = Level::detect($data['text']);

        return ['level' => $typed ?? $request->user()->class_level, 'from_message' => $typed !== null];
    }

    public function ask(Request $request, Tutor $tutor)
    {
        $data = $request->validate([
            'question' => 'required|string|max:2000',
            'conversation_id' => 'nullable|integer',
        ]);
        $user = $request->user();
        $conversation = isset($data['conversation_id'])
            ? $user->conversations()->findOrFail($data['conversation_id'])
            : null;

        $level = Level::detect($data['question']) ?? $conversation?->level ?? $user->class_level;

        $history = $conversation
            ? $conversation->messages()->latest('id')->limit(12)->get()->reverse()
                ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])->values()->all()
            : [];
        // The API expects the history to start with the student's turn.
        while ($history && $history[0]['role'] !== 'user') {
            array_shift($history);
        }
        $history[] = ['role' => 'user', 'content' => $data['question']];

        // Call Claude before saving, so a failed request leaves no half conversation behind.
        $reply = app(Wallet::class)->spend($user, config('brainshare.costs.ask'),
            fn () => $tutor->answer($history, $level, $user->country));

        $conversation ??= $user->conversations()->create(['title' => mb_substr($data['question'], 0, 80), 'level' => $level]);
        $conversation->update(['level' => $level]);
        $conversation->messages()->create(['role' => 'user', 'content' => $data['question']]);
        $message = $conversation->messages()->create(['role' => 'assistant', ...$reply]);

        return ['conversation_id' => $conversation->id, 'level' => $level, 'message' => $message];
    }

    public function conversations(Request $request)
    {
        return $request->user()->conversations()->latest('updated_at')->limit(50)->get();
    }

    public function conversation(Request $request, int $id)
    {
        return $request->user()->conversations()->with(['messages' => fn ($q) => $q->orderBy('id')])->findOrFail($id);
    }

    public function createCourse(Request $request)
    {
        $data = $request->validate(['topic' => 'required|string|max:200', 'level' => 'required|string|max:30']);
        $course = app(Wallet::class)->spend($request->user(), config('brainshare.costs.course'), function () use ($request, $data) {
            $course = $request->user()->courses()->create($data);
            GenerateOutline::dispatch($course);

            return $course;
        });

        return $course->fresh();
    }

    public function courses(Request $request)
    {
        $subscribed = DB::table('subscriptions')->where('user_id', $request->user()->id)->pluck('course_id');

        return Course::where('user_id', $request->user()->id)->orWhereIn('id', $subscribed)->latest()->get();
    }

    public function course(Request $request, int $id)
    {
        return Access::course($request->user(), $id)->load('lessons:id,course_id,unit_no,position,unit_title,title,status');
    }

    public function retryCourse(Request $request, int $id)
    {
        $course = $request->user()->courses()->findOrFail($id);

        if ($course->status === 'failed') {
            $course->update(['status' => 'pending']);
            GenerateOutline::dispatch($course);
        } else {
            $course->lessons()->where('status', 'failed')->get()->each(function (Lesson $lesson) {
                $lesson->update(['status' => 'pending']);
                GenerateLesson::dispatch($lesson);
            });
        }

        return $course;
    }

    public function lesson(Request $request, int $id)
    {
        $lesson = $this->ownLesson($request, $id);

        return [
            ...$lesson->only('id', 'title', 'unit_title', 'status', 'content', 'sources'),
            // Correct answers stay on the server until the test is submitted.
            'quiz' => array_map(fn ($q) => ['question' => $q['question'], 'options' => $q['options']], $lesson->quiz ?? []),
        ];
    }

    public function submitQuiz(Request $request, int $id)
    {
        $lesson = $this->ownLesson($request, $id);
        abort_unless($lesson->quiz, 422, 'This lesson has no test yet.');

        $answers = $request->validate([
            'answers' => 'required|array|size:'.count($lesson->quiz),
            'answers.*' => 'required|integer|between:0,3',
        ])['answers'];

        $results = [];
        foreach ($lesson->quiz as $i => $q) {
            $results[] = ['right' => (int) $answers[$i] === $q['correct'], 'correct' => $q['correct'], 'explanation' => $q['explanation']];
        }
        $score = count(array_filter($results, fn ($r) => $r['right']));
        $request->user()->attempts()->create(['lesson_id' => $lesson->id, 'score' => $score, 'total' => count($results)]);

        return ['score' => $score, 'total' => count($results), 'results' => $results];
    }

    public function notes(Request $request)
    {
        return Note::with('teacher:id,name')->where('student_id', $request->user()->id)->latest()->limit(30)->get();
    }

    private function ownLesson(Request $request, int $id): Lesson
    {
        return Access::lesson($request->user(), $id);
    }
}
