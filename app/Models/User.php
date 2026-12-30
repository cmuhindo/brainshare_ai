<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // role and approved_at are deliberately not fillable: they are set in code only.
    protected $fillable = ['name', 'email', 'password', 'class_level', 'school', 'district', 'country'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'approved_at' => 'datetime', 'verified_at' => 'datetime', 'library_until' => 'datetime',
            'public_profile' => 'boolean'];
    }

    public function children()
    {
        return $this->belongsToMany(User::class, 'parent_student', 'parent_id', 'student_id');
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /** Students this parent, teacher or school administrator is allowed to see. */
    public function visibleStudents()
    {
        if ($this->role === 'parent') {
            return $this->children();
        }

        $query = User::query()->where('role', 'student');
        $staff = $this->role === 'school_admin' || ($this->role === 'teacher' && $this->approved_at);

        if (! $staff || ! $this->school_id) {
            return $query->whereRaw('1 = 0');
        }

        // Only students the school has accepted.
        return $query->where('school_id', $this->school_id)->whereNotNull('approved_at');
    }

    /** May this account publish courses and books for others? */
    public function canPublish(): bool
    {
        return $this->role === 'admin' || $this->verified_at !== null;
    }
}
