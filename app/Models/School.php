<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class School extends Model
{
    protected $guarded = [];

    protected $casts = ['approved_at' => 'datetime'];

    public function url(): string
    {
        return url("/schools/{$this->code}/".Str::slug($this->name));
    }

    public static function newCode(): string
    {
        do {
            $code = (string) random_int(1000, 999999);
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
