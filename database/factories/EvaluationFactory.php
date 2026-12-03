<?php

namespace Database\Factories;

use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'TitreEval' => fake()->sentence(4),
            'TypeEval' => fake()->word(),
            'NoteMaxEval' => 20,
            'Instructions' => fake()->paragraph(),
            'FichierEval' => null,
            'IdCours' => fake()->numberBetween(1, 1000),
            'MatProf' => fake()->numberBetween(1, 1000),
        ];
    }
}
