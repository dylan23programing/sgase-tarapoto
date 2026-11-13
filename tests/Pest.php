<?php

use App\Models\Curso;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->in('Feature');

function crearPlanConCursos(
    ProgramaEstudio $programa,
    int $ciclo = 1,
    int $cantidad = 2,
    bool $vigente = true,
): PlanCurricular {
    $plan = PlanCurricular::factory()->for($programa, 'programa')->create(['vigente' => $vigente]);

    Curso::factory()->count($cantidad)->for($plan, 'plan')->create(['ciclo' => $ciclo]);

    return $plan;
}
