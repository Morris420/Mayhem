<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One date where you picked the workout yourself (push / pull / legs / ...) instead of the weekly schedule. */
#[Fillable(['user_id', 'date', 'focus'])]
class GymDayPlan extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }
}
