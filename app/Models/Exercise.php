<?php

namespace App\Models;

use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'module',
        'target_group',
        'type',
        'deadline',
        'max_score',
        'teacher_name',
        'instructions',
        'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'max_score' => 'decimal:2',
        ];
    }
}
