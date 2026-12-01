<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "My meals": a meal you eat often, with its totals worked out once
        // ("Standard yoghurt breakfast: 620 kcal, 52 g protein").
        if (! Schema::hasTable('meal_presets')) {
            Schema::create('meal_presets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('description', 255)->nullable();
                $table->unsignedSmallInteger('kcal');
                $table->decimal('protein', 6, 1);
                $table->timestamps();
            });
        }

        // A logged meal is a normal entry that remembers which meal it came from.
        // For those, `grams` holds portions x 100 (1 portion = 100), so the existing
        // "change the amount" maths keeps working: kcal_100g = the meal's kcal per portion.
        if (! Schema::hasColumn('meal_entries', 'meal_preset_id')) {
            Schema::table('meal_entries', function (Blueprint $table) {
                $table->foreignId('meal_preset_id')->nullable()->after('food_id')->constrained('meal_presets')->nullOnDelete();
                $table->boolean('is_meal')->default(false)->after('meal_preset_id'); // stays true if the meal is deleted later
            });
        }
    }

    public function down(): void
    {
        Schema::table('meal_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('meal_preset_id');
            $table->dropColumn('is_meal');
        });
        Schema::dropIfExists('meal_presets');
    }
};
