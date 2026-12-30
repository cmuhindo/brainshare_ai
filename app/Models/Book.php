<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    protected $guarded = [];

    public function chunks()
    {
        return $this->hasMany(BookChunk::class);
    }
}
