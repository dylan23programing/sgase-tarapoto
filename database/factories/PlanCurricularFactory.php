<?php

namespace Database\Factories;

use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanCurricular>
 */
class PlanCurricularFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'programa_estudio_id' => ProgramaEstudio::factory(),
            'nombre' => fake()->unique()->words(3, true),
            'vigente' => false,
        ];
    }

    public function vigente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'vigente' => true,
        ]);
    }
}
