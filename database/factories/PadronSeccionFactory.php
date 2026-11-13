<?php

namespace Database\Factories;

use App\Models\Estudiante;
use App\Models\PadronSeccion;
use App\Models\Seccion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PadronSeccion>
 */
class PadronSeccionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'estudiante_id' => Estudiante::factory(),
            'seccion_id' => Seccion::factory(),
            'periodo_academico_id' => fn (array $attributes): int => Seccion::findOrFail($attributes['seccion_id'])->periodo_academico_id,
            'fecha_primera_calificacion' => null,
        ];
    }

    public function conPrimeraCalificacion(): static
    {
        return $this->state(fn (array $attributes): array => [
            'fecha_primera_calificacion' => now(),
        ]);
    }
}
