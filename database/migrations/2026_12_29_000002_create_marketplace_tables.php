<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $t) {
            $t->id();
            $t->string('code', 8)->unique();
            $t->string('name');
            $t->string('district');
            $t->string('country');
            $t->text('about')->nullable();
            $t->unsignedInteger('ai_credits')->default(0);
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->change(); // school-registered students may have none yet
            $t->string('username', 40)->nullable()->unique();
            $t->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('verified_at')->nullable(); // may publish and sell
            $t->boolean('must_change_password')->default(false);
            $t->boolean('public_profile')->default(false);
            $t->string('public_id', 12)->nullable()->unique();
            $t->unsignedInteger('ai_credits')->default(0);
            $t->unsignedInteger('free_used')->default(0);
            $t->string('free_day', 10)->nullable();
            $t->dateTime('library_until')->nullable();
        });

        Schema::table('courses', function (Blueprint $t) {
            $t->string('subject', 60)->nullable();
            $t->unsignedInteger('price')->default(0);
            $t->timestamp('published_at')->nullable();
            $t->boolean('official')->default(false);
            $t->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'course_id']);
        });

        Schema::create('follows', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 8); // school, teacher
            $t->unsignedBigInteger('target_id');
            $t->primary(['user_id', 'kind', 'target_id']);
        });

        Schema::create('library_books', function (Blueprint $t) {
            $t->id();
            $t->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $t->string('title');
            $t->string('subject', 60)->nullable();
            $t->string('level', 30)->nullable();
            $t->text('description')->nullable();
            $t->unsignedInteger('price')->default(0);
            $t->string('path');
            $t->unsignedInteger('pages')->default(0);
            $t->string('status', 12)->default('pending');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('book_purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'library_book_id']);
        });

        // Pages opened with a library pass decide how pass money is shared between authors.
        Schema::create('page_reads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('library_book_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('page');
            $t->dateTime('shared_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'library_book_id', 'page']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete(); // who pays
            $t->foreignId('beneficiary_id')->constrained('users')->cascadeOnDelete(); // who receives
            $t->string('kind', 16); // credits, school_credits, course, book, pass
            $t->unsignedBigInteger('item_id')->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->unsignedInteger('amount');
            $t->string('reference', 40)->unique();
            $t->string('tracking_id', 60)->nullable()->index();
            $t->string('provider', 12);
            $t->string('status', 10)->default('pending');
            $t->string('note')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->dateTime('shared_at')->nullable();
            $t->timestamps();
        });

        Schema::create('earnings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->string('item');
            $t->unsignedInteger('gross');
            $t->unsignedInteger('fee');
            $t->unsignedInteger('amount');
            $t->timestamps();
        });

        Schema::create('payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('amount');
            $t->string('note');
            $t->timestamps();
        });

        Schema::create('past_papers', function (Blueprint $t) {
            $t->id();
            $t->string('board', 80);
            $t->string('subject', 60);
            $t->string('level', 30);
            $t->unsignedInteger('year');
            $t->string('path');
            $t->unsignedInteger('pages')->default(0);
            $t->json('questions')->nullable();
            $t->string('status', 12)->default('pending');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('paper_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('past_paper_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('question');
            $t->string('mode', 6); // guide, mark
            $t->text('answer')->nullable();
            $t->text('feedback');
            $t->timestamps();
        });

        Schema::create('awards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('sponsor')->nullable();
            $t->unsignedInteger('credits')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['awards', 'paper_reviews', 'past_papers', 'payouts', 'earnings', 'payments', 'page_reads',
            'book_purchases', 'library_books', 'follows', 'subscriptions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('courses', function (Blueprint $t) {
            $t->dropConstrainedForeignId('school_id');
            $t->dropColumn(['subject', 'price', 'published_at', 'official']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('school_id');
            $t->dropUnique(['username']);
            $t->dropUnique(['public_id']);
            $t->dropColumn(['username', 'verified_at', 'must_change_password', 'public_profile', 'public_id',
                'ai_credits', 'free_used', 'free_day', 'library_until']);
        });
        Schema::dropIfExists('schools');
    }
};
