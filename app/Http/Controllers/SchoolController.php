<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'school_name' => 'required|string|max:190', 'district' => 'required|string|max:120',
            'country' => 'required|string|max:120', 'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users', 'password' => 'required|string|min:8|confirmed',
        ]);

        $user = DB::transaction(function () use ($data) {
            $school = School::create([
                'code' => School::newCode(), 'name' => $data['school_name'],
                'district' => $data['district'], 'country' => $data['country'],
            ]);
            $user = $this->newUser('school_admin', $school, ['name' => $data['name'], 'email' => $data['email']]);
            $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/school');
    }

    public function dashboard(Request $request)
    {
        $school = School::findOrFail($request->user()->school_id);
        $members = User::where('school_id', $school->id)->whereIn('role', ['student', 'teacher'])->orderBy('name')->get();

        return view('school.dashboard', [
            'school' => $school,
            'pending' => $members->whereNull('approved_at'),
            'teachers' => $members->where('role', 'teacher')->whereNotNull('approved_at'),
            'students' => $members->where('role', 'student')->whereNotNull('approved_at'),
        ]);
    }

    public function about(Request $request)
    {
        School::findOrFail($request->user()->school_id)->update($request->validate(['about' => 'nullable|string|max:2000']));

        return back()->with('status', 'Saved.');
    }

    public function decide(Request $request, int $id)
    {
        $this->school($request);
        $member = User::where('school_id', $request->user()->school_id)->whereIn('role', ['student', 'teacher'])->findOrFail($id);

        $member->forceFill($request->boolean('approve')
            ? ['approved_at' => now()]
            : ['approved_at' => null, 'school_id' => null])->save();

        return back()->with('status', 'Saved.');
    }

    public function addTeacher(Request $request)
    {
        $school = $this->school($request);
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:users']);
        $password = $this->temporaryPassword();
        $teacher = $this->newUser('teacher', $school, $data);
        $teacher->forceFill(['password' => $password])->save();

        return view('school.slips', ['school' => $school, 'slips' => [[$teacher->name, $teacher->email, $password]]]);
    }

    /** One student per line: name, class, student number (optional), email (optional). */
    public function addStudents(Request $request)
    {
        set_time_limit(300); // hashing many passwords is slow on purpose
        $school = $this->school($request);
        $request->validate([
            'list' => 'required_without:file|nullable|string|max:50000',
            'file' => 'nullable|file|mimes:csv,txt|max:512',
            'consent' => 'accepted',
        ]);
        $text = $request->file('file') ? $request->file('file')->get() : $request->input('list');
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text))));
        abort_if(count($lines) > 200, 422, 'Add at most 200 students at a time.');

        $slips = [];
        $problems = [];
        $next = User::where('school_id', $school->id)->where('role', 'student')->count() + 1;

        foreach ($lines as $i => $line) {
            [$name, $class, $number, $email] = array_pad(array_map('trim', str_getcsv($line)), 4, '');
            if (strtolower($name) === 'name') {
                continue; // header row
            }
            $number = preg_replace('/[^A-Za-z0-9\-]/', '', $number);
            if ($number === '') {
                do {
                    $number = str_pad((string) $next++, 4, '0', STR_PAD_LEFT);
                } while (User::where('username', "{$school->code}-{$number}")->exists());
            }
            $username = Str::limit("{$school->code}-{$number}", 40, '');

            if ($name === '' || $class === '' || User::where('username', $username)->exists()
                || ($email !== '' && (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()))) {
                $problems[] = 'Line '.($i + 1).': missing name or class, or the number or email is already used.';

                continue;
            }

            $password = $this->temporaryPassword();
            $student = $this->newUser('student', $school, ['name' => $name, 'email' => $email ?: null, 'class_level' => $class]);
            $student->forceFill([
                'username' => $username, 'password' => $password, 'link_code' => Str::upper(Str::random(10)),
            ])->save();
            $slips[] = [$name, $username, $password];
        }

        return view('school.slips', ['school' => $school, 'slips' => $slips, 'problems' => $problems]);
    }

    public function resetPassword(Request $request, int $id)
    {
        $school = $this->school($request);
        $member = User::where('school_id', $school->id)->whereNotNull('approved_at')
            ->whereIn('role', ['student', 'teacher'])->findOrFail($id);
        // A school may not take over an account that someone registered for themselves.
        abort_unless($member->must_change_password || $member->username, 403,
            'This person registered with their own email. Ask them to use "Forgot your password?".');

        $password = $this->temporaryPassword();
        $member->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $member->tokens()->delete();

        return view('school.slips', ['school' => $school, 'slips' => [[$member->name, $member->username ?? $member->email, $password]]]);
    }

    private function school(Request $request): School
    {
        $school = School::findOrFail($request->user()->school_id);
        abort_unless($school->approved_at, 403, 'BrainShare has not approved your school yet.');

        return $school;
    }

    private function newUser(string $role, School $school, array $data): User
    {
        $user = new User([...$data, 'school' => $school->name, 'district' => $school->district, 'country' => $school->country]);

        return $user->forceFill([
            'role' => $role, 'school_id' => $school->id, 'approved_at' => now(), 'must_change_password' => true,
        ]);
    }

    private function temporaryPassword(): string
    {
        return Str::lower(Str::random(8));
    }
}
