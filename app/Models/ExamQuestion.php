<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamQuestion extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['options' => 'array'];
}
