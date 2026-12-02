<?php

use App\Models\Competencia;
use App\Models\CriterioEvaluacion;
use App\Models\CursoProgramado;
use App\Services\Academico\CalcularCalificacionesService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calcula Val 4.5 y nota 16 con promedios 4.7 y 5.0', function (): void {
    $curso = CursoProgramado::factory()->create();
    $comp1 = Competencia::factory()->create(['curso_programado_id' => $curso->getKey(), 'posicion' => 1]);
    $comp2 = Competencia::factory()->create(['curso_programado_id' => $curso->getKey(), 'posicion' => 2]);
    $crit1 = CriterioEvaluacion::factory()->create(['competencia_id' => $comp1->getKey(), 'posicion' => 1]);
    $crit2 = CriterioEvaluacion::factory()->create(['competencia_id' => $comp2->getKey(), 'posicion' => 1]);

    // Forzar promedios: comp1 criterio L (4), comp2 criterio D (5) -> Val 4.5
    $niveles = [$crit1->getKey() => 'L', $crit2->getKey() => 'D'];

    $resultado = app(CalcularCalificacionesService::class)->calcular($curso, $niveles);

    expect($resultado['completo'])->toBeTrue()
        ->and($resultado['val'])->toBe(4.5)
        ->and($resultado['nota'])->toBe(16);
});

it('devuelve D y nota 20 con todos D', function (): void {
    $curso = CursoProgramado::factory()->create();
    $comp = Competencia::factory()->create(['curso_programado_id' => $curso->getKey(), 'posicion' => 1]);
    $crit = CriterioEvaluacion::factory()->create(['competencia_id' => $comp->getKey(), 'posicion' => 1]);

    $resultado = app(CalcularCalificacionesService::class)->calcular($curso, [$crit->getKey() => 'D']);

    expect($resultado['completo'])->toBeTrue()
        ->and($resultado['nivel_final'])->toBe('D')
        ->and($resultado['nota'])->toBe(20);
});
