<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\User;
use Illuminate\Http\Request;

/** Parents (linked children) and approved teachers (students at their school). */
class OversightController extends Controller
{
    public function link(Request $request)
    {
        $code = $request->validate(['link_code' => 'required|string|max:12'])['link_code'];
        $student = User::where('role', 'student')->where('link_code', strtoupper(trim($code)))->first();
        abort_unless($student, 404, 'No student has that code.');
        $request->user()->children()->syncWithoutDetaching([$student->id]);

        return $student->only('id', 'name');
    }

    public function students(Request $request)
    {
        return $request->user()->visibleStudents()->orderBy('name')->get()
            ->map(fn ($s) => $s->only('id', 'name', 'class_level', 'school'));
    }

    public function progress(Request $request, int $id)
    {
        $student = $this->student($request, $id);

        return [
            'student' => $student->only('id', 'name', 'class_level', 'school', 'public_profile', 'public_id'),
            'questions_asked' => $student->conversations()->withCount(['messages' => fn ($q) => $q->where('role', 'user')])
                ->get()->sum('messages_count'),
            'courses' => $student->courses()->latest()->get(['id', 'topic', 'level', 'created_at']),
            'tests' => $student->attempts()->with('lesson:id,title')->latest()->limit(30)->get()
                ->map(fn ($a) => ['lesson' => $a->lesson->title, 'score' => $a->score, 'total' => $a->total, 'date' => $a->created_at]),
            'notes' => Note::with('teacher:id,name')->where('student_id', $student->id)->latest()->get(),
        ];
    }

    public function note(Request $request, int $id)
    {
        $student = $this->student($request, $id);
        $data = $request->validate(['body' => 'required|string|max:2000']);

        return Note::create(['student_id' => $student->id, 'teacher_id' => $request->user()->id, 'body' => $data['body']]);
    }

    private function student(Request $request, int $id): User
    {
        return $request->user()->visibleStudents()->where('users.id', $id)->firstOrFail();
    }
}
