<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    protected $guarded = [];

    protected $casts = [
        'layout' => 'array', 'answers' => 'array', 'marks' => 'array',
        'started_at' => 'datetime', 'deadline_at' => 'datetime', 'submitted_at' => 'datetime',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function open(): bool
    {
        // 30 seconds of grace for a slow connection.
        return ! $this->submitted_at && now()->lte($this->deadline_at->copy()->addSeconds(30));
    }
}
