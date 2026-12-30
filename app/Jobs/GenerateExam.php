<?php

namespace App\Jobs;

use App\Models\Exam;
use App\Services\Tutor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class GenerateExam implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 2;

    public function __construct(public Exam $exam) {}

    public function handle(Tutor $tutor): void
    {
        $total = config('brainshare.exam_questions');
        $typed = config('brainshare.exam_typed');
        $questions = [];

        // Two batches keep each request a manageable size.
        foreach ([1, 2] as $half) {
            $count = $half === 1 ? intdiv($total, 2) : $total - intdiv($total, 2);
            $typedNow = $half === 1 ? intdiv($typed, 2) : $typed - intdiv($typed, 2);
            $new = $tutor->examQuestions(
                $this->exam->subject, $this->exam->level, $count, $typedNow, $half,
                array_column($questions, 'question')
            );
            $questions = [...$questions, ...$new];
        }

        if (count($questions) < $total * 0.8) {
            throw new RuntimeException('Too few usable questions.');
        }

        $this->exam->questions()->delete();
        foreach ($questions as $q) {
            $this->exam->questions()->create($q);
        }
        $this->exam->update(['status' => 'ready']);
    }

    public function failed(?Throwable $e): void
    {
        $this->exam->update(['status' => 'failed']);
    }
}
