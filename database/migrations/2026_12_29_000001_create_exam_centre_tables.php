<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('leaderboard_hidden')->default(false));

        // Which papers the exam centre sets every day.
        Schema::create('exam_subjects', function (Blueprint $t) {
            $t->id();
            $t->string('subject', 60);
            $t->string('level', 30);
            $t->timestamps();
            $t->unique(['subject', 'level']);
        });

        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->string('subject', 60);
            $t->string('level', 30);
            $t->date('day');
            $t->dateTime('opens_at');
            $t->dateTime('closes_at');
            $t->unsignedInteger('minutes');
            $t->string('status', 12)->default('pending'); // pending, ready, failed, withdrawn
            $t->timestamps();
            $t->unique(['subject', 'level', 'day']);
        });

        Schema::create('exam_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->string('type', 8); // choice, typed
            $t->string('topic');
            $t->text('question');
            $t->json('options')->nullable();
            $t->text('answer'); // option number, or a model answer
            $t->text('explanation');
        });

        Schema::create('exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->json('layout');
            $t->json('answers')->nullable();
            $t->json('marks')->nullable();
            $t->dateTime('started_at');
            $t->dateTime('deadline_at');
            $t->dateTime('submitted_at')->nullable();
            $t->unsignedInteger('seconds')->nullable();
            $t->unsignedInteger('score')->nullable();
            $t->unsignedInteger('total');
            $t->timestamps();
            $t->unique(['exam_id', 'user_id']); // one sitting per student
        });
    }

    public function down(): void
    {
        foreach (['exam_attempts', 'exam_questions', 'exams', 'exam_subjects'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('leaderboard_hidden'));
    }
};
