<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PastPaper extends Model
{
    protected $guarded = [];

    protected $casts = ['questions' => 'array', 'published_at' => 'datetime'];
}
