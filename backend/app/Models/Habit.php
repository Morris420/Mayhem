<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'name', 'icon', 'color', 'target', 'unit', 'weekdays', 'skill_id', 'sort', 'archived_at'])]
class Habit extends Model
{
    public const ICONS = ['check', 'droplet', 'book', 'moon', 'sunrise', 'brain', 'footprints', 'dumbbell', 'utensils', 'heart', 'flame', 'leaf', 'pill', 'pen', 'phone-off', 'music'];

    public const COLORS = ['cyan', 'violet', 'emerald', 'amber', 'rose', 'sky', 'lime', 'orange'];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'archived_at' => 'datetime', 'target' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(HabitCheck::class);
    }

    /** Does this habit apply on that ISO weekday (1 = Monday)? */
    public function occursOnWeekday(int $weekday): bool
    {
        return empty($this->weekdays) || in_array($weekday, $this->weekdays, true);
    }
}
