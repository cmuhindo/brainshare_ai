<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookChunk extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
