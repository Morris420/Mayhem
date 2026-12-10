<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'date', 'weight', 'body_fat', 'waist', 'chest', 'arms', 'hips'])]
class BodyLog extends Model
{
    public const MEASURES = ['weight', 'body_fat', 'waist', 'chest', 'arms', 'hips'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'weight' => 'float', 'body_fat' => 'float', 'waist' => 'float',
            'chest' => 'float', 'arms' => 'float', 'hips' => 'float',
        ];
    }
}
