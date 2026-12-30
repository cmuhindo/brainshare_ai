<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PaperController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\AdminExamController;
use App\Http\Controllers\Web\ExamController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\OversightController;
use App\Http\Controllers\Web\StudentController;
use App\Http\Middleware\NoExamRunning;
use App\Http\Middleware\NoStore;
use App\Http\Middleware\Role;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home']);

Route::middleware(NoStore::class)->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register/{role}', [AuthController::class, 'registerForm'])->whereIn('role', ['student', 'parent', 'teacher', 'author']);
    Route::post('/register/{role}', [AuthController::class, 'register'])->whereIn('role', ['student', 'parent', 'teacher', 'author'])
        ->middleware('throttle:signup');

    Route::view('/forgot-password', 'auth.forgot');
    Route::post('/forgot-password', [PasswordController::class, 'send'])->middleware('throttle:reset');
    Route::get('/reset-password/{token}', [PasswordController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:reset');
});

Route::middleware(['auth', NoStore::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware(Role::class.':student')->group(function () {
        Route::get('/learn', [StudentController::class, 'learn']);
        Route::get('/chat/{id?}', [StudentController::class, 'chat'])->whereNumber('id')->middleware(NoExamRunning::class);
        Route::get('/courses/{id}', [StudentController::class, 'course'])->whereNumber('id');
        Route::get('/lessons/{id}', [StudentController::class, 'lesson'])->whereNumber('id')->middleware(NoExamRunning::class);
        Route::post('/lessons/{id}/quiz', [StudentController::class, 'quiz'])->whereNumber('id');

        // These can call Claude, so they are limited per student.
        Route::middleware(['throttle:10,1', NoExamRunning::class])->group(function () {
            Route::post('/start', [StudentController::class, 'start']);
            Route::post('/chat', [StudentController::class, 'ask']);
            Route::post('/courses', [StudentController::class, 'createCourse']);
            Route::post('/courses/{id}/retry', [StudentController::class, 'retry'])->whereNumber('id');
        });
    });

    Route::middleware(Role::class.':student')->group(function () {
        Route::get('/exams', [ExamController::class, 'index']);
        Route::get('/exams/{id}', [ExamController::class, 'show'])->whereNumber('id');
        Route::post('/exams/{id}/start', [ExamController::class, 'start'])->whereNumber('id');
        Route::post('/exams/{id}/save', [ExamController::class, 'save'])->whereNumber('id');
        Route::post('/exams/{id}/submit', [ExamController::class, 'submit'])->whereNumber('id');
        Route::post('/leaderboard/visibility', [ExamController::class, 'visibility']);
    });
    Route::get('/leaderboard', [ExamController::class, 'leaderboard']);

    Route::post('/children', [OversightController::class, 'link'])->middleware([Role::class.':parent', 'throttle:5,1']);
    Route::middleware(Role::class.':parent,teacher,school_admin')->group(function () {
        Route::get('/students', [OversightController::class, 'students']);
        Route::get('/students/{id}', [OversightController::class, 'progress'])->whereNumber('id');
    });
    Route::post('/students/{id}/notes', [OversightController::class, 'note'])->middleware(Role::class.':teacher')->whereNumber('id');

    Route::middleware(Role::class.':admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard']);
        Route::post('/books', [AdminController::class, 'upload']);
        Route::delete('/books/{book}', [AdminController::class, 'destroy']);
        Route::post('/schools/{school}/approve', [AdminController::class, 'approveSchool']);
        Route::post('/users/{user}/verify', [AdminController::class, 'verify']);
        Route::post('/payments/{payment}', [AdminController::class, 'decidePayment']);
        Route::post('/payouts', [AdminController::class, 'payout']);
        Route::post('/library-pool', [AdminController::class, 'sharePool']);
        Route::post('/unpublish/{type}/{id}', [AdminController::class, 'unpublish'])->whereIn('type', ['course', 'book']);
        Route::get('/awards', [AdminController::class, 'awards']);
        Route::post('/awards', [AdminController::class, 'award']);
        Route::get('/papers', [PaperController::class, 'manage']);
        Route::post('/papers', [PaperController::class, 'store']);
        Route::post('/papers/{paper}/publish', [PaperController::class, 'publish']);
        Route::delete('/papers/{paper}', [PaperController::class, 'destroy']);
        Route::get('/exams', [AdminExamController::class, 'index']);
        Route::get('/exams/{exam}', [AdminExamController::class, 'show']);
        Route::post('/exams/{exam}/regenerate', [AdminExamController::class, 'regenerate']);
        Route::post('/exams/{exam}/withdraw', [AdminExamController::class, 'withdraw']);
        Route::post('/exam-subjects', [AdminExamController::class, 'addSubject']);
        Route::delete('/exam-subjects/{subject}', [AdminExamController::class, 'removeSubject']);
        Route::delete('/questions/{question}', [AdminExamController::class, 'removeQuestion']);
    });
});

// Public pages and payment notices: no sign-in.
Route::get('/schools/{code}/{slug?}', [CatalogController::class, 'school']);
Route::get('/teachers/{publicId}/{slug?}', [CatalogController::class, 'teacher']);
Route::get('/students/{publicId}/{slug}', [CatalogController::class, 'student'])->where('publicId', 'p[a-z0-9]{9}');
Route::get('/pay/ipn', [BillingController::class, 'ipn'])->middleware('throttle:60,1');
Route::view('/register-school', 'school.register');
Route::post('/register-school', [SchoolController::class, 'register'])->middleware('throttle:signup');

Route::middleware(['auth', NoStore::class])->group(function () {
    Route::get('/account', [AccountController::class, 'show']);
    Route::post('/account/password', [AccountController::class, 'password'])->middleware('throttle:10,1');
    Route::post('/account/email', [AccountController::class, 'email'])->middleware('throttle:10,1');
    Route::post('/account/profile', [AccountController::class, 'profile']);
    Route::post('/children/{id}/profile', [AccountController::class, 'childProfile'])->middleware(Role::class.':parent');

    Route::get('/market', [CatalogController::class, 'market']);
    Route::post('/market/{id}/subscribe', [CatalogController::class, 'subscribe'])->middleware(Role::class.':student');
    Route::post('/follow', [CatalogController::class, 'follow']);

    Route::get('/papers', [PaperController::class, 'index']);
    Route::get('/library', [LibraryController::class, 'index']);
    // Library and paper pages are closed to a student who is sitting an exam.
    Route::middleware(NoExamRunning::class)->group(function () {
        Route::get('/library/{id}', [LibraryController::class, 'read'])->whereNumber('id');
        Route::get('/library/{id}/pages/{page}', [LibraryController::class, 'page'])->whereNumber(['id', 'page'])->middleware('throttle:60,1');
        Route::get('/papers/{id}', [PaperController::class, 'show'])->whereNumber('id');
        Route::get('/papers/{id}/pages/{page}', [PaperController::class, 'page'])->whereNumber(['id', 'page']);
        Route::post('/papers/{id}/questions/{question}', [PaperController::class, 'help'])->whereNumber(['id', 'question'])
            ->middleware([Role::class.':student', 'throttle:10,1']);
    });

    Route::get('/store', [BillingController::class, 'store']);
    Route::post('/store/buy', [BillingController::class, 'buy'])->middleware('throttle:10,1');
    Route::post('/store/payments/{id}', [BillingController::class, 'note']);
    Route::get('/earnings', [BillingController::class, 'earnings'])->middleware(Role::class.':teacher,author,school_admin');

    Route::middleware(Role::class.':teacher,author')->group(function () {
        Route::get('/author/books', [LibraryController::class, 'mine']);
        Route::post('/author/books', [LibraryController::class, 'store']);
        Route::post('/author/books/{id}', [LibraryController::class, 'publish']);
    });

    Route::middleware(Role::class.':teacher,school_admin,admin')->prefix('create')->group(function () {
        Route::get('/', [CreatorController::class, 'index']);
        Route::post('/', [CreatorController::class, 'store']);
        Route::get('/lessons/{id}', [CreatorController::class, 'lesson']);
        Route::post('/lessons/{id}', [CreatorController::class, 'updateLesson']);
        Route::delete('/lessons/{id}', [CreatorController::class, 'deleteLesson']);
        Route::get('/{id}', [CreatorController::class, 'edit'])->whereNumber('id');
        Route::post('/{id}/lessons', [CreatorController::class, 'addLesson']);
        Route::post('/{id}/publish', [CreatorController::class, 'publish']);
    });

    Route::middleware(Role::class.':school_admin')->prefix('school')->group(function () {
        Route::get('/', [SchoolController::class, 'dashboard']);
        Route::post('/about', [SchoolController::class, 'about']);
        Route::post('/students', [SchoolController::class, 'addStudents']);
        Route::post('/teachers', [SchoolController::class, 'addTeacher']);
        Route::post('/members/{id}', [SchoolController::class, 'decide']);
        Route::post('/members/{id}/password', [SchoolController::class, 'resetPassword']);
    });
});

// Pesapal sends the payer back here; the status is checked with Pesapal, not taken from this address.
Route::get('/pay/callback', [BillingController::class, 'callback'])->middleware('throttle:30,1');
