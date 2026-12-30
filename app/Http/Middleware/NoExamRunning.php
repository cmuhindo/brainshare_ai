<?php

namespace App\Http\Middleware;

use App\Models\ExamAttempt;
use Closure;
use Illuminate\Http\Request;

/** The tutor and lessons are locked while the student is sitting an exam. */
class NoExamRunning
{
    public function handle(Request $request, Closure $next)
    {
        $sitting = ExamAttempt::where('user_id', $request->user()->id)
            ->whereNull('submitted_at')->where('deadline_at', '>', now())->exists();

        abort_if($sitting, 403, 'Finish your exam first. Study help opens again after you submit.');

        return $next($request);
    }
}
