<?php

use App\Filament\Resources\PlanCurriculars\Pages\CreatePlanCurricular;
use App\Filament\Resources\PlanCurriculars\Pages\EditPlanCurricular;
use App\Filament\Resources\PlanCurriculars\Pages\ListPlanCurriculars;
use App\Models\Curso;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\User;
use App\Services\Academico\PlanCurricularService;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('crea un plan curricular sin vigencia dentro del programa elegido', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();

    $this->actingAs($secretario);

    Livewire::test(CreatePlanCurricular::class)
        ->fillForm([
            'programa_estudio_id' => $programa->getKey(),
            'nombre' => 'Plan Curricular 2026',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $plan = PlanCurricular::query()->where('nombre', 'Plan Curricular 2026')->firstOrFail();

    expect($plan->programa_estudio_id)->toBe($programa->getKey())
        ->and($plan->vigente)->toBeFalse();
});

it('rechaza un plan con el mismo nombre en su programa sin distinguir mayúsculas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    PlanCurricular::factory()->for($programa, 'programa')->create(['nombre' => 'Plan Curricular 2026']);

    $this->actingAs($secretario);

    Livewire::test(CreatePlanCurricular::class)
        ->fillForm([
            'programa_estudio_id' => $programa->getKey(),
            'nombre' => 'PLAN CURRICULAR 2026',
        ])
        ->call('create')
        ->assertHasFormErrors(['nombre']);

    expect(PlanCurricular::query()->count())->toBe(1);
});

it('admite el mismo nombre de plan en programas distintos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $primerPrograma = ProgramaEstudio::factory()->create();
    $segundoPrograma = ProgramaEstudio::factory()->create();
    PlanCurricular::factory()->for($primerPrograma, 'programa')->create(['nombre' => 'Plan Curricular 2026']);

    $this->actingAs($secretario);

    Livewire::test(CreatePlanCurricular::class)
        ->fillForm([
            'programa_estudio_id' => $segundoPrograma->getKey(),
            'nombre' => 'Plan Curricular 2026',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(PlanCurricular::query()->where('nombre', 'Plan Curricular 2026')->count())->toBe(2);
});

it('rechaza un nombre de plan repetido al editar dentro del mismo programa', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = PlanCurricular::factory()->for($programa, 'programa')->create(['nombre' => 'Plan 2025']);
    PlanCurricular::factory()->for($programa, 'programa')->create(['nombre' => 'Plan 2026']);

    $this->actingAs($secretario);

    Livewire::test(EditPlanCurricular::class, ['record' => $plan->getKey()])
        ->fillForm(['nombre' => 'plan 2026'])
        ->call('save')
        ->assertHasFormErrors(['nombre']);

    expect($plan->refresh()->nombre)->toBe('Plan 2025');
});

it('marca un plan como vigente y conserva el anterior con sus cursos y la vigencia de otros programas', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $otroPrograma = ProgramaEstudio::factory()->create();

    $planAnterior = PlanCurricular::factory()->for($programa, 'programa')->vigente()->create();
    $cursoAnterior = Curso::factory()->for($planAnterior, 'plan')->create([
        'nombre' => 'Comunicación',
        'ciclo' => 1,
        'creditos' => 4,
    ]);

    $planNuevo = PlanCurricular::factory()->for($programa, 'programa')->create();
    $planDeOtroPrograma = PlanCurricular::factory()->for($otroPrograma, 'programa')->vigente()->create();

    app(PlanCurricularService::class)->marcarVigente($planNuevo);

    expect($planNuevo->refresh()->vigente)->toBeTrue()
        ->and($planAnterior->refresh()->vigente)->toBeFalse()
        ->and($planDeOtroPrograma->refresh()->vigente)->toBeTrue()
        ->and($planAnterior->cursos()->count())->toBe(1)
        ->and($cursoAnterior->refresh()->ciclo)->toBe(1)
        ->and($cursoAnterior->refresh()->creditos)->toBe(4);
});

it('mantiene el resultado al volver a marcar el mismo plan como vigente', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = PlanCurricular::factory()->for($programa, 'programa')->vigente()->create();

    app(PlanCurricularService::class)->marcarVigente($plan);
    app(PlanCurricularService::class)->marcarVigente($plan);

    expect($plan->refresh()->vigente)->toBeTrue()
        ->and(PlanCurricular::query()->where('programa_estudio_id', $programa->getKey())->where('vigente', true)->count())->toBe(1);
});

it('marca un plan como vigente desde el listado y oculta la acción para el plan ya vigente', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $planAnterior = PlanCurricular::factory()->for($programa, 'programa')->vigente()->create();
    $planNuevo = PlanCurricular::factory()->for($programa, 'programa')->create();

    $this->actingAs($secretario);

    Livewire::test(ListPlanCurriculars::class)
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete')
        ->assertTableActionHidden('marcarVigente', $planAnterior)
        ->callTableAction('marcarVigente', $planNuevo)
        ->assertNotified();

    expect($planNuevo->refresh()->vigente)->toBeTrue()
        ->and($planAnterior->refresh()->vigente)->toBeFalse();
});

it('conserva la vigencia anterior cuando falla la transacción', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $planAnterior = PlanCurricular::factory()->for($programa, 'programa')->vigente()->create(['nombre' => 'Plan anterior']);
    $planBloqueado = PlanCurricular::factory()->for($programa, 'programa')->create(['nombre' => 'Plan bloqueado']);

    DB::statement("ALTER TABLE planes_curriculares ADD CONSTRAINT planes_curriculares_prueba_check CHECK (NOT (vigente AND nombre = 'Plan bloqueado'))");

    expect(fn () => app(PlanCurricularService::class)->marcarVigente($planBloqueado))
        ->toThrow(QueryException::class);

    expect($planAnterior->refresh()->vigente)->toBeTrue()
        ->and($planBloqueado->refresh()->vigente)->toBeFalse();
});
