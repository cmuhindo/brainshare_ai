<?php

use App\Jobs\GenerateExam;
use App\Jobs\MarkAttempt;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamSubject;
use App\Models\User;
use App\Services\ExamHall;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('brainshare:admin {email}', function (string $email) {
    $password = $this->secret('Password (8 characters or more)');
    if (strlen((string) $password) < 8) {
        $this->error('Password too short.');

        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error('That email already has an account.');

        return 1;
    }
    $user = new User(['name' => 'Admin', 'email' => $email, 'password' => $password]);
    $user->role = 'admin';
    $user->save();
    $this->info('Admin created.');
})->purpose('Create a BrainShare admin account');

Artisan::command('brainshare:exams', function (ExamHall $hall) {
    $zone = config('brainshare.exam_timezone');

    // Today's and tomorrow's paper for every subject on the list.
    foreach (ExamSubject::all() as $item) {
        foreach ([now($zone), now($zone)->addDay()] as $date) {
            $day = $date->toDateString();
            if (Exam::where('subject', $item->subject)->where('level', $item->level)->whereDate('day', $day)->exists()) {
                continue;
            }
            $at = fn (string $time) => Carbon::parse("{$day} {$time}", $zone)->setTimezone(config('app.timezone'));
            $exam = Exam::create([
                'subject' => $item->subject, 'level' => $item->level, 'day' => $day,
                'opens_at' => $at(config('brainshare.exam_opens')), 'closes_at' => $at(config('brainshare.exam_closes')),
                'minutes' => config('brainshare.exam_minutes'),
            ]);
            GenerateExam::dispatch($exam);
        }
    }

    // Hand in papers whose time ran out, and retry marking that got stuck.
    ExamAttempt::whereNull('submitted_at')->where('deadline_at', '<', now()->subSeconds(30))->get()
        ->each(fn ($attempt) => $hall->finish($attempt));
    ExamAttempt::whereNotNull('submitted_at')->whereNull('score')->where('updated_at', '<', now()->subHour())->get()
        ->each(function ($attempt) {
            $attempt->touch();
            MarkAttempt::dispatch($attempt);
        });
})->purpose('Set the daily papers and close finished sittings');

Schedule::command('brainshare:exams')->everyMinute()->withoutOverlapping();

Artisan::command('brainshare:pesapal-ipn', function (\App\Services\Billing $billing) {
    $this->info('Add this to .env: PESAPAL_IPN_ID='.$billing->registerIpn());
})->purpose('Register the payment notice address with Pesapal');

// Catch payments whose notice never arrived.
Schedule::call(function () {
    $billing = app(\App\Services\Billing::class);
    \App\Models\Payment::where('provider', 'pesapal')->where('status', 'pending')->whereNotNull('tracking_id')
        ->where('created_at', '>', now()->subDays(2))->get()
        ->each(fn ($p) => rescue(fn () => $billing->verify($p)));
})->everyTenMinutes();
