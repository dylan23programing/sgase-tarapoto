<?php

use App\Enums\DenominacionSeccion;
use App\Enums\Rol;
use App\Filament\Resources\PlanCurriculars\Pages\EditPlanCurricular;
use App\Filament\Resources\PlanCurriculars\RelationManagers\CursosRelationManager;
use App\Models\Docente;
use App\Models\PeriodoAcademico;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\User;
use App\Services\Secciones\CrearSeccionService;
use App\Services\Usuarios\UsuarioService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('impide cambiar el programa de un plan que ya tiene secciones', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $otroPrograma = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);

    $this->actingAs($secretario);

    Livewire::test(EditPlanCurricular::class, ['record' => $plan->getKey()])
        ->fillForm(['programa_estudio_id' => $otroPrograma->getKey()])
        ->call('save')
        ->assertHasFormErrors([
            'programa_estudio_id' => 'No se puede cambiar el programa de un plan que ya tiene cursos o secciones.',
        ]);

    expect($plan->refresh()->programa_estudio_id)->toBe($programa->getKey());
});

it('impide cambiar el programa de un plan que ya tiene cursos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $otroPrograma = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);

    $this->actingAs($secretario);

    Livewire::test(EditPlanCurricular::class, ['record' => $plan->getKey()])
        ->fillForm(['programa_estudio_id' => $otroPrograma->getKey()])
        ->call('save')
        ->assertHasFormErrors([
            'programa_estudio_id' => 'No se puede cambiar el programa de un plan que ya tiene cursos o secciones.',
        ]);

    expect($plan->refresh()->programa_estudio_id)->toBe($programa->getKey());
});

it('permite cambiar el programa de un plan sin cursos ni secciones', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $otroPrograma = ProgramaEstudio::factory()->create();
    $plan = PlanCurricular::factory()->for($programa, 'programa')->create();

    $this->actingAs($secretario);

    Livewire::test(EditPlanCurricular::class, ['record' => $plan->getKey()])
        ->fillForm(['programa_estudio_id' => $otroPrograma->getKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($plan->refresh()->programa_estudio_id)->toBe($otroPrograma->getKey());
});

it('impide cambiar el ciclo de un curso que ya está programado en una sección', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);

    $curso = $plan->cursos()->firstOrFail();

    $this->actingAs($secretario);

    Livewire::test(CursosRelationManager::class, [
        'ownerRecord' => $plan,
        'pageClass' => EditPlanCurricular::class,
    ])
        ->callTableAction('edit', $curso, data: [
            'nombre' => $curso->nombre,
            'ciclo' => 2,
            'creditos' => $curso->creditos,
        ])
        ->assertHasTableActionErrors(['ciclo']);

    expect($curso->refresh()->ciclo)->toBe(1);
});

it('permite cambiar el ciclo de un curso sin programar', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);

    $curso = $plan->cursos()->firstOrFail();

    $this->actingAs($secretario);

    Livewire::test(CursosRelationManager::class, [
        'ownerRecord' => $plan,
        'pageClass' => EditPlanCurricular::class,
    ])
        ->callTableAction('edit', $curso, data: [
            'nombre' => $curso->nombre,
            'ciclo' => 2,
            'creditos' => $curso->creditos,
        ])
        ->assertHasNoTableActionErrors();

    expect($curso->refresh()->ciclo)->toBe(2);
});

it('impide cambiar el rol de una cuenta con perfil docente', function (): void {
    $administrador = User::factory()->administrador()->create();
    $docente = Docente::factory()->create();

    expect(fn () => app(UsuarioService::class)->actualizar(
        $docente->user,
        ['role' => Rol::SecretarioAcademico->value],
        $administrador,
    ))->toThrow(ValidationException::class);

    expect($docente->user->refresh()->hasRole(Rol::Docente->value))->toBeTrue();
});

it('permite actualizar una cuenta con perfil docente sin cambiar su rol', function (): void {
    $administrador = User::factory()->administrador()->create();
    $docente = Docente::factory()->create();

    app(UsuarioService::class)->actualizar(
        $docente->user,
        ['nombres' => 'Nombre actualizado'],
        $administrador,
    );

    expect($docente->user->refresh()->nombres)->toBe('Nombre actualizado')
        ->and($docente->user->hasRole(Rol::Docente->value))->toBeTrue();
});
