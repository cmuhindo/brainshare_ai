<?php

namespace App\Jobs;

use App\Models\Course;
use App\Models\User;
use App\Services\Tutor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateOutline implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 2;

    public function __construct(public Course $course) {}

    public function handle(Tutor $tutor): void
    {
        $country = User::find($this->course->user_id)->country ?? 'Uganda';
        $units = $tutor->outline($this->course->topic, $this->course->level, $country);

        $this->course->lessons()->delete();

        foreach (array_values($units) as $u => $unit) {
            foreach (array_values($unit['subtopics']) as $s => $title) {
                $this->course->lessons()->create([
                    'unit_no' => $u + 1,
                    'position' => $s + 1,
                    'unit_title' => mb_substr($unit['title'], 0, 250),
                    'title' => mb_substr($title, 0, 250),
                ]);
            }
        }

        $this->course->update(['status' => 'ready']);
        $this->course->lessons()->get()->each(fn ($lesson) => GenerateLesson::dispatch($lesson));
    }

    public function failed(?Throwable $e): void
    {
        $this->course->update(['status' => 'failed']);
    }
}
