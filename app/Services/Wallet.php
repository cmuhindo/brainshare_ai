<?php

namespace App\Services;

use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/** AI credits. Spent in this order: free daily allowance, then the school's pool, then the user's own. */
class Wallet
{
    public function balance(User $user): array
    {
        $today = now(config('brainshare.exam_timezone'))->toDateString();
        $school = $user->school_id && $user->approved_at ? School::find($user->school_id) : null;

        return [
            'free' => max(0, config('brainshare.ai_free_daily') - ($user->free_day === $today ? $user->free_used : 0)),
            'school' => $school?->ai_credits ?? 0,
            'own' => $user->ai_credits,
        ];
    }

    /** Charges first, runs the work, and gives the credits back if the work fails. */
    public function spend(User $user, int $cost, callable $work): mixed
    {
        if ($user->role === 'admin') {
            return $work();
        }
        $taken = $this->take($user, $cost);

        try {
            return $work();
        } catch (Throwable $e) {
            $this->giveBack($user, $taken);
            throw $e;
        }
    }

    private function take(User $user, int $cost): array
    {
        return DB::transaction(function () use ($user, $cost) {
            $fresh = User::lockForUpdate()->find($user->id);
            $school = $fresh->school_id && $fresh->approved_at ? School::lockForUpdate()->find($fresh->school_id) : null;
            $balance = $this->balance($fresh);

            if (array_sum($balance) < $cost) {
                throw ValidationException::withMessages([
                    'credits' => "You need {$cost} AI credits for this. Your free credits return tomorrow.",
                ]);
            }

            $free = min($cost, $balance['free']);
            $pool = min($cost - $free, $school?->ai_credits ?? 0);
            $own = $cost - $free - $pool;
            $today = now(config('brainshare.exam_timezone'))->toDateString();

            $fresh->forceFill([
                'free_used' => ($fresh->free_day === $today ? $fresh->free_used : 0) + $free,
                'free_day' => $today,
                'ai_credits' => $fresh->ai_credits - $own,
            ])->save();
            if ($pool) {
                $school->decrement('ai_credits', $pool);
            }

            return ['free' => $free, 'school' => $pool, 'own' => $own, 'school_id' => $school?->id];
        });
    }

    private function giveBack(User $user, array $taken): void
    {
        User::whereKey($user->id)->where('free_used', '>=', $taken['free'])->decrement('free_used', $taken['free']);
        if ($taken['own']) {
            User::whereKey($user->id)->increment('ai_credits', $taken['own']);
        }
        if ($taken['school']) {
            School::whereKey($taken['school_id'])->increment('ai_credits', $taken['school']);
        }
    }
}
