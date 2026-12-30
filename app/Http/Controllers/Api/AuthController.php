<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        return $this->session($this->createAccount($request));
    }

    /** Used by both the mobile app and the web portal, so the sign-up rules stay the same. */
    public function createAccount(Request $request): User
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['student', 'parent', 'teacher', 'author'])], // never admin
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users',
            'password' => 'required|string|min:8',
            'class_level' => 'required_if:role,student|nullable|string|max:30',
            'school' => 'nullable|string|max:190',
            'school_code' => 'nullable|string|max:8',
            'district' => 'required|string|max:120',
            'country' => 'required|string|max:120',
        ]);

        $school = null;
        if (! empty($data['school_code']) && in_array($data['role'], ['student', 'teacher'], true)) {
            $school = School::where('code', $data['school_code'])->whereNotNull('approved_at')->first();
            if (! $school) {
                throw ValidationException::withMessages(['school_code' => 'No school has that code.']);
            }
        }

        $user = new User(collect($data)->except('school_code', 'role')->all());
        $user->role = $data['role'];
        $user->link_code = $data['role'] === 'student' ? Str::upper(Str::random(10)) : null;
        // Joining by code still needs the school's approval.
        if ($school) {
            $user->forceFill(['school_id' => $school->id, 'school' => $school->name]);
        }
        $user->save();

        return $user;
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:190', 'password' => 'required|string']);
        $user = User::where(str_contains($data['login'], '@') ? 'email' : 'username', $data['login'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Wrong email, student ID or password.']);
        }

        return $this->session($user);
    }

    public function me(Request $request)
    {
        return $this->profile($request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function session(User $user): array
    {
        return ['token' => $user->createToken('app')->plainTextToken, 'user' => $this->profile($user)];
    }

    private function profile(User $user): array
    {
        return [
            ...$user->only('id', 'name', 'email', 'username', 'role', 'class_level', 'school', 'district', 'country', 'link_code'),
            'approved' => $user->approved_at !== null,
            'must_change_password' => (bool) $user->must_change_password,
            'credits' => app(Wallet::class)->balance($user),
        ];
    }
}
