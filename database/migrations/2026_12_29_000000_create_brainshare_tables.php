<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('student')->index();
            $t->string('class_level', 30)->nullable();
            $t->string('school')->nullable();
            $t->string('district')->nullable();
            $t->string('country')->nullable();
            $t->string('link_code', 12)->nullable()->unique();
            $t->timestamp('approved_at')->nullable();
        });

        Schema::create('parent_student', function (Blueprint $t) {
            $t->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->primary(['parent_id', 'student_id']);
        });

        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('level', 30);
            $t->timestamps();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->string('role', 12);
            $t->longText('content');
            $t->json('sources')->nullable();
            $t->timestamps();
        });

        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('topic');
            $t->string('level', 30);
            $t->string('status', 12)->default('pending');
            $t->timestamps();
        });

        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('unit_no');
            $t->unsignedInteger('position');
            $t->string('unit_title');
            $t->string('title');
            $t->longText('content')->nullable();
            $t->json('quiz')->nullable();
            $t->json('sources')->nullable();
            $t->string('status', 12)->default('pending');
            $t->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('score');
            $t->unsignedInteger('total');
            $t->timestamps();
        });

        Schema::create('notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('subject')->nullable();
            $t->string('level', 30)->nullable();
            $t->string('path');
            $t->string('status', 12)->default('pending');
            $t->unsignedInteger('pages')->default(0);
            $t->string('error')->nullable();
            $t->timestamps();
        });

        Schema::create('book_chunks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('page');
            $t->text('content');
        });
    }

    public function down(): void
    {
        foreach (['book_chunks', 'books', 'notes', 'quiz_attempts', 'lessons', 'courses', 'messages', 'conversations', 'parent_student'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'class_level', 'school', 'district', 'country', 'link_code', 'approved_at']);
        });
    }
};
