<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A meal you eat often, with its calories and protein worked out once. */
#[Fillable(['user_id', 'name', 'description', 'kcal', 'protein'])]
class MealPreset extends Model
{
    protected function casts(): array
    {
        return ['kcal' => 'integer', 'protein' => 'float'];
    }
}
