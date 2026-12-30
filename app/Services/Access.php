<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LibraryBook;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Who may open what. */
class Access
{
    public static function subscribed(User $user, int $courseId): bool
    {
        return DB::table('subscriptions')->where('user_id', $user->id)->where('course_id', $courseId)->exists();
    }

    public static function course(User $user, int $id): Course
    {
        $course = Course::findOrFail($id);
        abort_unless($course->user_id === $user->id || $user->role === 'admin' || self::subscribed($user, $id), 404);

        return $course;
    }

    public static function lesson(User $user, int $id): Lesson
    {
        $lesson = Lesson::findOrFail($id);
        self::course($user, $lesson->course_id);

        return $lesson;
    }

    public static function ownsBook(User $user, LibraryBook $book): bool
    {
        return $book->author_id === $user->id || $user->role === 'admin'
            || DB::table('book_purchases')->where('user_id', $user->id)->where('library_book_id', $book->id)->exists();
    }

    public static function passActive(User $user): bool
    {
        return $user->library_until !== null && now()->lt($user->library_until);
    }

    public static function canRead(User $user, LibraryBook $book): bool
    {
        if (self::ownsBook($user, $book)) {
            return true;
        }

        return $book->published_at && $book->status === 'ready' && ($book->price === 0 || self::passActive($user));
    }
}
