<?php

use App\Filament\Pages\MisCursos;
use App\Models\CalificacionCriterio;
use App\Models\Docente;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\User;
use App\Services\Academico\ConfigurarEvaluacionService;
use App\Services\Secciones\CrearSeccionService;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function prepararCursoAsignado(): array
{
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, cantidad: 2);
    $periodo = PeriodoAcademico::factory()->create();
    $seccion = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);
    $docente = Docente::factory()->create();
    $curso = $seccion->cursosProgramados()->firstOrFail();
    $curso->forceFill(['docente_id' => $docente->getKey()])->save();

    return [$docente, $curso, $seccion, $periodo];
}

it('permite al docente responsable configurar competencias y criterios', function (): void {
    [$docente, $curso] = prepararCursoAsignado();
    $usuario = $docente->user;

    $this->actingAs($usuario);

    app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 2,
        'criterios' => [3, 1],
    ], $usuario);

    $curso->refresh()->load('competencias.criterios');

    expect($curso->competencias)->toHaveCount(2)
        ->and($curso->competencias->first()->posicion)->toBe(1)
        ->and($curso->competencias->first()->criterios)->toHaveCount(3)
        ->and($curso->competencias->last()->criterios)->toHaveCount(1);
});

it('rechaza cantidades fuera de rango o faltantes', function (): void {
    [$docente, $curso] = prepararCursoAsignado();
    $usuario = $docente->user;

    expect(fn () => app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 0,
        'criterios' => [],
    ], $usuario))->toThrow(ValidationException::class);

    expect(fn () => app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 4,
        'criterios' => [1, 1, 1, 1],
    ], $usuario))->toThrow(ValidationException::class);

    expect(fn () => app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 2,
        'criterios' => [2],
    ], $usuario))->toThrow(ValidationException::class);

    expect(fn () => app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 2,
        'criterios' => [4, 1],
    ], $usuario))->toThrow(ValidationException::class);
});

it('rechaza a usuarios que no son el docente responsable', function (): void {
    [$docente, $curso] = prepararCursoAsignado();
    $otroDocente = Docente::factory()->create();
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();

    foreach ([$otroDocente->user, $secretario, $administrador] as $usuario) {
        expect(fn () => app(ConfigurarEvaluacionService::class)->configurar($curso, [
            'competencias' => 1,
            'criterios' => [1],
        ], $usuario))->toThrow(AuthorizationException::class);
    }
});

it('bloquea la edición tras registrar la primera calificación', function (): void {
    [$docente, $curso] = prepararCursoAsignado();
    $usuario = $docente->user;

    app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 1,
        'criterios' => [2],
    ], $usuario);

    $competencia = $curso->competencias()->firstOrFail();
    $criterio = $competencia->criterios()->firstOrFail();
    CalificacionCriterio::factory()->create([
        'padron_seccion_id' => PadronSeccion::factory()->create(['seccion_id' => $curso->seccion_id])->getKey(),
        'criterio_evaluacion_id' => $criterio->getKey(),
        'nivel' => 'D',
    ]);
    $curso->forceFill(['primera_calificacion_at' => now()])->save();

    expect(fn () => app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 2,
        'criterios' => [1, 1],
    ], $usuario))->toThrow(ValidationException::class);
});

it('reduce las cantidades y elimina las posiciones sobrantes', function (): void {
    [$docente, $curso] = prepararCursoAsignado();
    $usuario = $docente->user;

    app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 3,
        'criterios' => [3, 2, 1],
    ], $usuario);

    app(ConfigurarEvaluacionService::class)->configurar($curso, [
        'competencias' => 2,
        'criterios' => [1, 1],
    ], $usuario);

    $curso->refresh()->load('competencias.criterios');

    expect($curso->competencias)->toHaveCount(2)
        ->and($curso->competencias->first()->criterios)->toHaveCount(1)
        ->and($curso->competencias->last()->criterios)->toHaveCount(1);
});

it('permite cantidades distintas en las secciones A y B', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, cantidad: 1);
    $periodo = PeriodoAcademico::factory()->create();

    $seccionA = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);
    $seccionB = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'A',
    ]);

    $docente = Docente::factory()->create();
    $cursoA = $seccionA->cursosProgramados()->firstOrFail();
    $cursoB = $seccionB->cursosProgramados()->firstOrFail();
    $cursoA->forceFill(['docente_id' => $docente->getKey()])->save();
    $cursoB->forceFill(['docente_id' => $docente->getKey()])->save();

    $usuario = $docente->user;

    app(ConfigurarEvaluacionService::class)->configurar($cursoA, ['competencias' => 1, 'criterios' => [3]], $usuario);
    app(ConfigurarEvaluacionService::class)->configurar($cursoB, ['competencias' => 2, 'criterios' => [1, 1]], $usuario);

    expect($cursoA->refresh()->competencias)->toHaveCount(1)
        ->and($cursoB->refresh()->competencias)->toHaveCount(2);
});

it('muestra la página Mis cursos al docente', function (): void {
    [$docente] = prepararCursoAsignado();
    $this->actingAs($docente->user);

    Livewire::test(MisCursos::class)
        ->assertOk();
});
