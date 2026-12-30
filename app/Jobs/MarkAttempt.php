<?php

namespace App\Jobs;

use App\Models\ExamAttempt;
use App\Services\Tutor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MarkAttempt implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public ExamAttempt $attempt) {}

    public function handle(Tutor $tutor): void
    {
        $answers = $this->attempt->answers ?? [];
        $marks = [];
        $unsure = [];
        $clean = fn (string $s) => trim(mb_strtolower(preg_replace('/\s+/u', ' ', $s)), " .");

        foreach ($this->attempt->exam->questions as $q) {
            $given = trim((string) ($answers[$q->id] ?? ''));
            if ($given === '') {
                $marks[$q->id] = false;
            } elseif ($q->type === 'choice') {
                $marks[$q->id] = $given === $q->answer;
            } elseif ($clean($given) === $clean($q->answer)) {
                $marks[$q->id] = true;
            } else {
                $unsure[] = ['id' => $q->id, 'question' => $q->question, 'model_answer' => $q->answer, 'student_answer' => $given];
            }
        }

        // Only typed answers that don't match exactly need the AI, in one request.
        if ($unsure) {
            $verdicts = $tutor->mark($unsure);
            foreach ($unsure as $item) {
                $marks[$item['id']] = $verdicts[$item['id']] ?? false;
            }
        }

        $this->attempt->update(['marks' => $marks, 'score' => count(array_filter($marks))]);
    }
}
