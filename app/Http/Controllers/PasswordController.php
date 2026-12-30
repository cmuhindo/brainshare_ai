<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/** Forgotten passwords. The email link always opens the web page, for web and mobile users alike. */
class PasswordController extends Controller
{
    public function send(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            report($e); // a mail setup problem: check the log
        }

        // The same reply either way, so nobody can find out which emails have accounts.
        $message = 'If that email has an account, we have sent a link to reset the password.';

        return $request->is('api/*') ? response()->json(['message' => $message]) : back()->with('status', $message);
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset($data + $request->only('password_confirmation'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();

            // Sign the account out everywhere: phones and, with database sessions, browsers.
            $user->tokens()->delete();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('status', 'Password changed. You can sign in now.')
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => 'That link is wrong or has expired. Ask for a new one.']);
    }
}
