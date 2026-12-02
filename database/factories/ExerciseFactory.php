<?php

namespace Database\Factories;

use App\Models\Exercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'module' => fake()->word(),
            'target_group' => fake()->words(2, true),
            'type' => fake()->randomElement(['homework', 'exam', 'qcm']),
            'deadline' => today()->addDays(7),
            'max_score' => 20,
            'teacher_name' => fake()->name(),
            'instructions' => fake()->paragraph(),
            'attachment_path' => null,
        ];
    }
}
