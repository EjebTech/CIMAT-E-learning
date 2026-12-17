<?php

namespace Database\Factories;

use App\Models\Evaluation;
use App\Models\Module;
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
            'TypeEval' => fake()->randomElement(['exercice', 'devoir']),
            'Instructions' => fake()->paragraph(),
            'FichierEval' => null,
            'DateEcheance' => now()->addWeek(),
            'IdMod' => fn (): int => Module::firstOrCreate(['NomMod' => fake()->word()])->IdMod,
            'MatProf' => fake()->numberBetween(1, 1000),
        ];
    }
}
