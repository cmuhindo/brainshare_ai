<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\AuthController as Accounts;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function home(Request $request)
    {
        if ($request->user()) {
            return redirect(match ($request->user()->role) {
                'student' => '/learn',
                'parent', 'teacher' => '/students',
                'author' => '/author/books',
                'school_admin' => '/school',
                'admin' => '/admin',
                default => '/login',
            });
        }

        return view('welcome');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:190', 'password' => 'required|string']);
        $credentials = [str_contains($data['login'], '@') ? 'email' : 'username' => $data['login'], 'password' => $data['password']];

        // No "remember me": these computers are often shared.
        if (! Auth::attempt($credentials)) {
            return back()->withInput($request->only('login'))->withErrors(['login' => 'Wrong email, student ID or password.']);
        }
        $request->session()->regenerate();

        return redirect('/');
    }

    public function registerForm(string $role)
    {
        return view('auth.register', ['role' => $role]);
    }

    public function register(Request $request, Accounts $accounts, string $role)
    {
        $request->merge(['role' => $role]); // the route only allows student, parent or teacher
        $request->validate(['password' => 'required|confirmed']);
        Auth::login($accounts->createAccount($request));
        $request->session()->regenerate();

        return redirect('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'You have signed out.');
    }
}
