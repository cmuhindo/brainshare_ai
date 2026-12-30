<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];

    protected $casts = ['official' => 'boolean', 'published_at' => 'datetime'];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('unit_no')->orderBy('position');
    }
}
