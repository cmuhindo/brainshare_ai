<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateLesson;
use App\Jobs\GenerateOutline;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\Wallet;
use App\Support\Level;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Teachers, schools and the BrainShare admin write courses here, then publish them. */
class CreatorController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::where('user_id', $request->user()->id)->latest()->get();
        $counts = DB::table('subscriptions')->whereIn('course_id', $courses->pluck('id'))
            ->groupBy('course_id')->selectRaw('course_id, COUNT(*) as n')->pluck('n', 'course_id');

        return view('create.index', ['courses' => $courses, 'counts' => $counts]);
    }

    public function store(Request $request, Wallet $wallet)
    {
        $data = $request->validate([
            'topic' => 'required|string|max:200', 'level' => 'required|string|max:30',
            'subject' => 'required|string|max:60', 'method' => 'required|in:ai,blank',
        ]);
        $user = $request->user();
        $forSchool = $user->role === 'school_admin' || ($request->boolean('for_school') && $user->approved_at);

        $make = fn () => Course::create([
            'user_id' => $user->id, 'topic' => $data['topic'], 'subject' => ucwords(strtolower($data['subject'])),
            'level' => Level::detect($data['level']) ?? $data['level'],
            'school_id' => $forSchool ? $user->school_id : null,
            'official' => $user->role === 'admin',
            'status' => $data['method'] === 'ai' ? 'pending' : 'ready',
        ]);

        if ($data['method'] === 'blank') {
            $course = $make();
        } else {
            $course = $wallet->spend($user, config('brainshare.costs.course'), function () use ($make) {
                GenerateOutline::dispatch($course = $make());

                return $course;
            });
        }

        return redirect("/create/{$course->id}");
    }

    public function edit(Request $request, int $id)
    {
        return view('create.edit', ['course' => $this->own($request, $id)->load('lessons')]);
    }

    public function addLesson(Request $request, int $id, Wallet $wallet)
    {
        $course = $this->own($request, $id);
        $data = $request->validate([
            'unit_no' => 'required|integer|min:1|max:50', 'unit_title' => 'required|string|max:190',
            'title' => 'required|string|max:190', 'method' => 'required|in:ai,write',
        ]);
        $make = fn () => $course->lessons()->create([
            ...collect($data)->except('method')->all(),
            'position' => $course->lessons()->where('unit_no', $data['unit_no'])->max('position') + 1,
            'content' => $data['method'] === 'write' ? '' : null,
            'status' => $data['method'] === 'write' ? 'ready' : 'pending',
        ]);
        $course->update(['status' => 'ready']);

        if ($data['method'] === 'ai') {
            $wallet->spend($request->user(), config('brainshare.costs.lesson'), fn () => GenerateLesson::dispatch($make()));

            return back()->with('status', 'The lesson is being written.');
        }

        return redirect('/create/lessons/'.$make()->id);
    }

    public function lesson(Request $request, int $id)
    {
        return view('create.lesson', ['lesson' => $this->ownLesson($request, $id)]);
    }

    public function updateLesson(Request $request, int $id)
    {
        $lesson = $this->ownLesson($request, $id);
        $data = $request->validate([
            'title' => 'required|string|max:190', 'content' => 'required|string|max:60000',
            'remove' => 'nullable|array', 'question' => 'nullable|string|max:500',
            'options' => 'nullable|array|size:4', 'options.*' => 'nullable|string|max:200',
            'correct' => 'nullable|integer|between:0,3', 'explanation' => 'nullable|string|max:500',
        ]);
        $quiz = array_values(array_diff_key($lesson->quiz ?? [], $data['remove'] ?? []));

        // A new test question is added when all of its parts are filled in.
        $options = $data['options'] ?? [];
        if (! empty($data['question']) && count(array_filter($options, fn ($o) => $o !== null)) === 4) {
            $quiz[] = [
                'question' => $data['question'], 'options' => array_values($options),
                'correct' => (int) ($data['correct'] ?? 0), 'explanation' => $data['explanation'] ?? '',
            ];
        }
        $lesson->update(['title' => $data['title'], 'content' => $data['content'], 'quiz' => $quiz, 'status' => 'ready']);

        return back()->with('status', 'Saved.');
    }

    public function deleteLesson(Request $request, int $id)
    {
        $lesson = $this->ownLesson($request, $id);
        $lesson->delete();

        return redirect("/create/{$lesson->course_id}");
    }

    public function publish(Request $request, int $id)
    {
        $course = $this->own($request, $id);

        if (! $request->boolean('publish')) {
            $course->update(['published_at' => null]); // existing subscribers keep their access

            return back()->with('status', 'Removed from the marketplace.');
        }

        $price = $request->validate(['price' => 'required|integer|min:0|max:5000000'])['price'];
        // A school's own course needs an approved school; a personal one needs BrainShare's verification.
        $schoolBacked = $course->school?->approved_at && $request->user()->approved_at;
        abort_unless($request->user()->canPublish() || $schoolBacked, 403, 'BrainShare has not verified your account yet.');
        $unfinished = $course->lessons()->where(fn ($q) => $q->where('status', '!=', 'ready')
            ->orWhereNull('content')->orWhere('content', ''))->exists();
        abort_if($unfinished || ! $course->lessons()->exists(), 422, 'Every lesson must be written before publishing.');

        $course->update(['price' => $course->official ? 0 : $price, 'published_at' => now()]);

        return back()->with('status', 'Published.');
    }

    private function own(Request $request, int $id): Course
    {
        return Course::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function ownLesson(Request $request, int $id): Lesson
    {
        $lesson = Lesson::findOrFail($id);
        $this->own($request, $lesson->course_id);

        return $lesson;
    }
}
