<?php

use App\Filament\Resources\Seccions\Pages\ViewSeccion;
use App\Filament\Resources\Seccions\RelationManagers\CursosProgramadosRelationManager;
use App\Models\Docente;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Secciones\AsignarDocenteService;
use App\Services\Secciones\CrearSeccionService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function relationManagerCursosProgramados(Seccion $seccion)
{
    return Livewire::test(CursosProgramadosRelationManager::class, [
        'ownerRecord' => $seccion,
        'pageClass' => ViewSeccion::class,
    ]);
}

/**
 * @return array{0: Seccion, 1: Seccion, 2: PeriodoAcademico}
 */
function dosSeccionesConCursos(): array
{
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, cantidad: 1);
    $periodo = PeriodoAcademico::factory()->create();

    app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);
    app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'A',
    ]);

    return [
        Seccion::query()->where('denominacion', 'A')->sole(),
        Seccion::query()->where('denominacion', 'B')->sole(),
        $periodo,
    ];
}

it('permite asignar responsables distintos al mismo curso en las secciones A y B', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$seccionA, $seccionB] = dosSeccionesConCursos();
    $docenteA = Docente::factory()->create();
    $docenteB = Docente::factory()->create();

    $this->actingAs($secretario);

    $cursoA = $seccionA->cursosProgramados()->sole();
    $cursoB = $seccionB->cursosProgramados()->sole();

    relationManagerCursosProgramados($seccionA)
        ->callTableAction('asignarDocente', $cursoA, ['docente_id' => $docenteA->getKey()])
        ->assertHasNoTableActionErrors();

    relationManagerCursosProgramados($seccionB)
        ->callTableAction('asignarDocente', $cursoB, ['docente_id' => $docenteB->getKey()])
        ->assertHasNoTableActionErrors();

    expect($cursoA->refresh()->docente_id)->toBe($docenteA->getKey())
        ->and($cursoB->refresh()->docente_id)->toBe($docenteB->getKey())
        ->and($cursoA->curso_id)->toBe($cursoB->curso_id);
});

it('muestra docente por asignar y reasigna mientras el curso está abierto', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$seccion] = dosSeccionesConCursos();
    $curso = $seccion->cursosProgramados()->sole();
    $primerDocente = Docente::factory()->create();
    $segundoDocente = Docente::factory()->create();

    $this->actingAs($secretario);

    relationManagerCursosProgramados($seccion)
        ->assertSee('Docente por asignar');

    app(AsignarDocenteService::class)->asignar($curso, ['docente_id' => $primerDocente->getKey()]);
    app(AsignarDocenteService::class)->asignar($curso, ['docente_id' => $segundoDocente->getKey()]);

    expect($curso->refresh()->docente_id)->toBe($segundoDocente->getKey())
        ->and($curso->getKey())->toBe($seccion->cursosProgramados()->sole()->getKey());
});

it('impide reasignar un curso cerrado y oculta la acción', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$seccion] = dosSeccionesConCursos();
    $curso = $seccion->cursosProgramados()->sole();
    $docente = Docente::factory()->create();
    $curso->forceFill(['fecha_cierre' => now()])->save();

    $this->actingAs($secretario);

    relationManagerCursosProgramados($seccion)
        ->assertTableActionHidden('asignarDocente', $curso);

    expect(fn () => app(AsignarDocenteService::class)->asignar($curso, ['docente_id' => $docente->getKey()]))
        ->toThrow(ValidationException::class);

    expect($curso->refresh()->docente_id)->toBeNull();
});

it('impide asignar un docente con cuenta inactiva', function (): void {
    [$seccion] = dosSeccionesConCursos();
    $curso = $seccion->cursosProgramados()->sole();
    $docente = Docente::factory()->create();
    $docente->user->forceFill(['is_active' => false])->save();

    expect(fn () => app(AsignarDocenteService::class)->asignar($curso, ['docente_id' => $docente->getKey()]))
        ->toThrow(ValidationException::class);

    expect($curso->refresh()->docente_id)->toBeNull();
});

it('reserva la asignación docente al secretario académico', function (): void {
    $administrador = User::factory()->administrador()->create();
    [$seccion] = dosSeccionesConCursos();
    $curso = $seccion->cursosProgramados()->sole();

    expect($administrador->can('asignarDocente', $curso))->toBeFalse()
        ->and(User::factory()->secretarioAcademico()->create()->can('asignarDocente', $curso))->toBeTrue();
});
