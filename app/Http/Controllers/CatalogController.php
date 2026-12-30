<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\School;
use App\Models\User;
use App\Services\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The marketplace and public profiles. */
class CatalogController extends Controller
{
    public function market(Request $request)
    {
        $user = $request->user();
        $follows = DB::table('follows')->where('user_id', $user->id)->get()->groupBy('kind');
        $schoolIds = $follows->get('school', collect())->pluck('target_id');
        $teacherIds = $follows->get('teacher', collect())->pluck('target_id');

        $courses = Course::whereNotNull('published_at')
            ->when($request->query('q'), fn ($q, $v) => $q->where('topic', 'like', "%{$v}%"))
            ->when($request->query('level'), fn ($q, $v) => $q->where('level', $v))
            ->when($request->query('subject'), fn ($q, $v) => $q->where('subject', $v))
            ->when($request->query('show') === 'curriculum', fn ($q) => $q->where('official', true))
            ->when($request->query('show') === 'following', fn ($q) => $q->where(
                fn ($w) => $w->whereIn('school_id', $schoolIds)->orWhereIn('user_id', $teacherIds)))
            ->latest('published_at')->limit(100)->get();

        $data = $courses->map(function (Course $c) use ($user, $schoolIds, $teacherIds) {
            $school = $c->school_id ? School::find($c->school_id) : null;
            $teacher = User::find($c->user_id);
            $kind = $school ? 'school' : 'teacher';
            $target = $school?->id ?? $teacher->id;

            return [
                'id' => $c->id, 'topic' => $c->topic, 'subject' => $c->subject, 'level' => $c->level,
                'price' => $c->price, 'official' => (bool) $c->official,
                'by' => $c->official ? 'BrainShare curriculum' : ($school?->name ?? $teacher->name),
                'profile' => $c->official ? null : ($school ? $school->url() : $this->teacherUrl($teacher)),
                'follow' => $c->official ? null : ['kind' => $kind, 'id' => $target,
                    'following' => ($school ? $schoolIds : $teacherIds)->contains($target)],
                'subscribed' => Access::subscribed($user, $c->id),
            ];
        })->all();

        return $request->is('api/*') ? $data : view('market', ['courses' => $data]);
    }

    /** Free courses are joined at once. Paid ones go through the store. */
    public function subscribe(Request $request, int $id)
    {
        $course = Course::whereNotNull('published_at')->findOrFail($id);
        abort_unless($course->price === 0, 422, 'This course is paid for on the web portal.');

        DB::table('subscriptions')->insertOrIgnore([
            'user_id' => $request->user()->id, 'course_id' => $course->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $request->is('api/*') ? ['course_id' => $course->id] : redirect("/courses/{$course->id}");
    }

    public function follow(Request $request)
    {
        $data = $request->validate(['kind' => 'required|in:school,teacher', 'id' => 'required|integer']);
        $exists = $data['kind'] === 'school'
            ? School::whereKey($data['id'])->whereNotNull('approved_at')->exists()
            : User::whereKey($data['id'])->whereNotNull('verified_at')->exists();
        abort_unless($exists, 404);

        $row = ['user_id' => $request->user()->id, 'kind' => $data['kind'], 'target_id' => $data['id']];
        if (! DB::table('follows')->where($row)->delete()) {
            DB::table('follows')->insert($row);
        }

        return $request->is('api/*') ? response()->noContent() : back();
    }

    // Public pages: no sign-in, so show only what is safe for anyone on the internet.

    public function school(string $code)
    {
        $school = School::where('code', $code)->whereNotNull('approved_at')->firstOrFail();

        return view('public', [
            'title' => $school->name,
            'lines' => [$school->district.', '.$school->country, $school->about],
            'courses' => Course::where('school_id', $school->id)->whereNotNull('published_at')->get(),
        ]);
    }

    public function teacher(string $publicId)
    {
        $teacher = User::where('public_id', $publicId)->whereIn('role', ['teacher', 'author'])
            ->where('public_profile', true)->whereNotNull('verified_at')->firstOrFail();

        return view('public', [
            'title' => $teacher->name,
            'lines' => [$teacher->school],
            'courses' => Course::where('user_id', $teacher->id)->whereNull('school_id')->whereNotNull('published_at')->get(),
        ]);
    }

    /** Only with a parent's consent: first name, initial and achievements. No school or district. */
    public function student(string $publicId)
    {
        $student = User::where('public_id', $publicId)->where('role', 'student')->where('public_profile', true)->firstOrFail();
        $parts = preg_split('/\s+/', trim($student->name));
        $name = $parts[0].(count($parts) > 1 ? ' '.mb_substr(end($parts), 0, 1).'.' : '');
        $papers = $student->leaderboard_hidden ? null : DB::table('exam_attempts')->where('user_id', $student->id)
            ->whereNotNull('score')->selectRaw('COUNT(*) as n, AVG(score * 100.0 / total) as avg')->first();

        return view('public', [
            'title' => $name,
            'lines' => [
                $papers && $papers->n ? "{$papers->n} exam centre papers, average ".round($papers->avg).'%' : null,
                ...DB::table('awards')->where('user_id', $student->id)->pluck('title')->map(fn ($t) => "Award: {$t}")->all(),
            ],
            'courses' => collect(),
        ]);
    }

    private function teacherUrl(User $teacher): ?string
    {
        return $teacher->public_profile && $teacher->public_id
            ? url("/teachers/{$teacher->public_id}/".Str::slug($teacher->name)) : null;
    }
}
