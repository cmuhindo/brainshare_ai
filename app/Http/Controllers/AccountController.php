<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        return view('account', ['user' => $request->user()]);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current' => 'required|current_password:web',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'must_change_password' => false])->save();
        $request->user()->tokens()->delete();

        return back()->with('status', 'Password changed.');
    }

    public function email(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:190|unique:users,email,'.$request->user()->id,
            'current' => 'required|current_password:web',
        ]);
        $request->user()->forceFill(['email' => $data['email']])->save();

        return back()->with('status', 'Email saved. It can now be used to reset your password.');
    }

    /** Teachers and authors choose this for themselves. */
    public function profile(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['teacher', 'author'], true), 403);
        $this->setPublic($request->user(), $request->boolean('public'));

        return back()->with('status', 'Saved.');
    }

    /** A student's page needs a parent's consent, so only a linked parent can switch it on. */
    public function childProfile(Request $request, int $id)
    {
        $child = $request->user()->children()->findOrFail($id);
        $this->setPublic($child, $request->boolean('public'));

        return back()->with('status', 'Saved.');
    }

    private function setPublic(User $user, bool $on): void
    {
        // Random, so profiles cannot be found by counting. The prefix keeps it distinct from numeric ids.
        $user->forceFill(['public_profile' => $on, 'public_id' => $user->public_id ?? 'p'.Str::lower(Str::random(9))])->save();
    }
}
