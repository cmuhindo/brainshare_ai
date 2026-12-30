<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\OversightController;
use App\Http\Controllers\Api\StudyController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PaperController;
use App\Http\Controllers\PasswordController;
use App\Http\Middleware\NoExamRunning;
use App\Http\Middleware\Role;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:signup');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('forgot-password', [PasswordController::class, 'send'])->middleware('throttle:reset');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::middleware(Role::class.':student')->group(function () {
        Route::post('level', [StudyController::class, 'level']);
        Route::get('conversations', [StudyController::class, 'conversations']);
        Route::get('conversations/{id}', [StudyController::class, 'conversation'])->middleware(NoExamRunning::class);
        Route::get('courses', [StudyController::class, 'courses']);
        Route::get('courses/{id}', [StudyController::class, 'course']);
        Route::get('lessons/{id}', [StudyController::class, 'lesson'])->middleware(NoExamRunning::class);
        Route::post('lessons/{id}/quiz', [StudyController::class, 'submitQuiz']);
        Route::get('notes', [StudyController::class, 'notes']);

        // These cost money (Claude API calls), so they are limited per student.
        Route::middleware(['throttle:10,1', NoExamRunning::class])->group(function () {
            Route::post('ask', [StudyController::class, 'ask']);
            Route::post('courses', [StudyController::class, 'createCourse']);
            Route::post('courses/{id}/retry', [StudyController::class, 'retryCourse']);
        });
    });

    Route::middleware(Role::class.':student')->group(function () {
        Route::get('exams', [ExamController::class, 'index']);
        Route::get('exams/{id}', [ExamController::class, 'show']);
        Route::post('exams/{id}/start', [ExamController::class, 'start']);
        Route::post('exams/{id}/save', [ExamController::class, 'save']);
        Route::post('exams/{id}/submit', [ExamController::class, 'submit']);
        Route::post('leaderboard/visibility', [ExamController::class, 'visibility']);
    });
    Route::get('leaderboard', [ExamController::class, 'leaderboard']);

    Route::get('market', [CatalogController::class, 'market']);
    Route::post('market/{id}/subscribe', [CatalogController::class, 'subscribe'])->middleware(Role::class.':student');
    Route::post('follow', [CatalogController::class, 'follow']);
    Route::get('library', [LibraryController::class, 'index']);
    Route::get('papers', [PaperController::class, 'index']);
    Route::middleware(NoExamRunning::class)->group(function () {
        Route::get('library/{id}/pages/{page}', [LibraryController::class, 'page'])->middleware('throttle:60,1');
        Route::get('papers/{id}', [PaperController::class, 'show']);
        Route::get('papers/{id}/pages/{page}', [PaperController::class, 'page']);
        Route::post('papers/{id}/questions/{question}', [PaperController::class, 'help'])
            ->middleware([Role::class.':student', 'throttle:10,1']);
    });

    Route::post('children', [OversightController::class, 'link'])->middleware([Role::class.':parent', 'throttle:5,1']);
    Route::middleware(Role::class.':parent,teacher,school_admin')->group(function () {
        Route::get('students', [OversightController::class, 'students']);
        Route::get('students/{id}', [OversightController::class, 'progress']);
    });
    Route::post('students/{id}/notes', [OversightController::class, 'note'])->middleware(Role::class.':teacher');
});
