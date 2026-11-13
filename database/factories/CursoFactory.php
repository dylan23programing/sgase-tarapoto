<?php

namespace Database\Factories;

use App\Models\Curso;
use App\Models\PlanCurricular;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Curso>
 */
class CursoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_curricular_id' => PlanCurricular::factory(),
            'nombre' => fake()->unique()->words(3, true),
            'ciclo' => fake()->numberBetween(1, 10),
            'creditos' => fake()->numberBetween(1, 30),
        ];
    }
}
