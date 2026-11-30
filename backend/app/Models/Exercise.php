<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'name', 'body_part', 'note', 'weekdays', 'goal_weight', 'goal_date'])]
class Exercise extends Model
{
    use SoftDeletes;

    /**
     * Also the order exercises are listed in (push muscles, pull muscles, legs, rest).
     * 'arms' is the old catch-all from before biceps/triceps existed; it counts as both push and pull.
     */
    public const BODY_PARTS = ['chest', 'shoulders', 'triceps', 'back', 'biceps', 'arms', 'legs', 'core', 'cardio'];

    /** Position in BODY_PARTS, for sorting. */
    public static function partOrder(string $part): int
    {
        $i = array_search($part, self::BODY_PARTS, true);

        return $i === false ? 99 : $i;
    }

    protected function casts(): array
    {
        return [
            'weekdays' => 'array',
            'goal_weight' => 'float',
            'goal_date' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ExerciseLog::class);
    }

    public function occursOnWeekday(int $isoWeekday): bool
    {
        return in_array($isoWeekday, $this->weekdays ?? [], true);
    }
}
