<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'habit_id', 'date', 'count'])]
class HabitCheck extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'count' => 'integer'];
    }

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
