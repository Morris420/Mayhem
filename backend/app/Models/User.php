<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['username', 'password', 'guild', 'bio'])]
#[Hidden(['password', 'remember_token', 'account_key_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Defaults for a brand-new (not yet re-fetched) model. They mirror the
     * database column defaults so the API never sees null xp/guild right
     * after registration.
     */
    protected $attributes = [
        'xp' => 0,
        'guild' => 'Solo Hunter',
        'kcal_goal' => 2500,
        'protein_goal' => 150,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'account_key_created_at' => 'datetime',
            'goal_weight' => 'float',
        ];
    }

    public function briefcaseItems(): HasMany
    {
        return $this->hasMany(BriefcaseItem::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function habitChecks(): HasMany
    {
        return $this->hasMany(HabitCheck::class);
    }

    public function bodyLogs(): HasMany
    {
        return $this->hasMany(BodyLog::class);
    }

    public function gymDayPlans(): HasMany
    {
        return $this->hasMany(GymDayPlan::class);
    }

    public function googleConnection(): HasOne
    {
        return $this->hasOne(GoogleConnection::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function foods(): HasMany
    {
        return $this->hasMany(Food::class);
    }

    public function mealPresets(): HasMany
    {
        return $this->hasMany(MealPreset::class);
    }

    public function mealEntries(): HasMany
    {
        return $this->hasMany(MealEntry::class);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class);
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    public function exerciseLogs(): HasMany
    {
        return $this->hasMany(ExerciseLog::class);
    }

    /**
     * Achievements this user has unlocked, with the pivot's unlocked_at
     * timestamp available on each achievement (via $achievement->pivot).
     */
    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class)
            ->withPivot('unlocked_at')
            ->withTimestamps();
    }
}
