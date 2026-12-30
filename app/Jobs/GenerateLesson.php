<?php

namespace App\Jobs;

use App\Models\Lesson;
use App\Models\User;
use App\Services\Tutor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateLesson implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 2;

    public function __construct(public Lesson $lesson) {}

    public function handle(Tutor $tutor): void
    {
        $course = $this->lesson->course;
        $country = User::find($course->user_id)->country ?? 'Uganda';

        $this->lesson->update([
            ...$tutor->lesson($course->topic, $this->lesson->unit_title, $this->lesson->title, $course->level, $country),
            'status' => 'ready',
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->lesson->update(['status' => 'failed']);
    }
}
