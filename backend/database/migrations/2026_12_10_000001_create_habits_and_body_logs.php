<?php

use Database\Seeders\AchievementSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A habit: something you do every day (or on some weekdays), optionally a number of times.
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('icon', 20)->default('check');
            $table->string('color', 12)->default('cyan');
            $table->unsignedSmallInteger('target')->default(1); // times per day ("8" glasses)
            $table->string('unit', 16)->nullable();             // "glasses", "min"
            $table->json('weekdays')->nullable();                // ISO 1..7; null = every day
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });

        // One row = "on this day I did this habit `count` times".
        Schema::create('habit_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('habit_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('count')->default(1);
            $table->timestamps();
            $table->unique(['habit_id', 'date']);
            $table->index(['user_id', 'date']);
        });

        // Body: one row per day with whatever you measured (weight, body fat, tape measurements).
        Schema::create('body_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('weight', 5, 2)->nullable();   // kg
            $table->decimal('body_fat', 4, 1)->nullable(); // %
            $table->decimal('waist', 5, 1)->nullable();    // cm
            $table->decimal('chest', 5, 1)->nullable();
            $table->decimal('arms', 5, 1)->nullable();
            $table->decimal('hips', 5, 1)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('goal_weight', 5, 2)->nullable();
        });

        // New achievements for habits.
        (new AchievementSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('goal_weight'));
        Schema::dropIfExists('body_logs');
        Schema::dropIfExists('habit_checks');
        Schema::dropIfExists('habits');
    }
};
