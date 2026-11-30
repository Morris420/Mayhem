<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A one-line note per exercise ("seat on 4, slow negatives").
        if (! Schema::hasColumn('exercises', 'note')) {
            Schema::table('exercises', function (Blueprint $table) {
                $table->string('note', 160)->nullable()->after('body_part');
            });
        }

        // "Today is a push day" - overrides the weekly schedule for one date.
        if (! Schema::hasTable('gym_day_plans')) {
            Schema::create('gym_day_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->date('date');
                $table->string('focus', 20); // a key of GymPlanner::FOCUS
                $table->timestamps();
                $table->unique(['user_id', 'date']);
            });
        }

        // Profile: avatar picture + a short line about you.
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable()->after('guild');
            }
            if (! Schema::hasColumn('users', 'bio')) {
                $table->string('bio', 160)->nullable()->after('guild');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_day_plans');
        Schema::table('exercises', fn (Blueprint $table) => $table->dropColumn('note'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avatar_path', 'bio']));
    }
};
