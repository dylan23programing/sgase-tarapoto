<?php

use App\Filament\Resources\PlanCurriculars\Pages\EditPlanCurricular;
use App\Filament\Resources\PlanCurriculars\RelationManagers\CursosRelationManager;
use App\Models\Curso;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function relationManagerCursos(PlanCurricular $plan)
{
    return Livewire::test(CursosRelationManager::class, [
        'ownerRecord' => $plan,
        'pageClass' => EditPlanCurricular::class,
    ])->call('loadTable');
}

it('registra un curso vinculado al plan de la ficha con ciclo y créditos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->assertTableActionDoesNotExist('delete')
        ->assertFormFieldDoesNotExist('plan_curricular_id')
        ->callTableAction('create', data: [
            'nombre' => 'Comunicación',
            'ciclo' => 1,
            'creditos' => 4,
        ])
        ->assertHasNoTableActionErrors();

    $curso = Curso::query()->where('nombre', 'Comunicación')->firstOrFail();

    expect($curso->plan_curricular_id)->toBe($plan->getKey())
        ->and($curso->ciclo)->toBe(1)
        ->and($curso->creditos)->toBe(4);
});

it('muestra el ciclo en números romanos y los créditos en el listado', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();
    $curso = Curso::factory()->for($plan, 'plan')->create([
        'nombre' => 'Matemática',
        'ciclo' => 7,
        'creditos' => 5,
    ]);

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->assertCanSeeTableRecords([$curso])
        ->assertTableColumnFormattedStateSet('ciclo', 'VII', $curso)
        ->assertTableColumnStateSet('creditos', 5, $curso);
});

it('rechaza un curso con el mismo nombre en el plan sin distinguir mayúsculas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();
    Curso::factory()->for($plan, 'plan')->create(['nombre' => 'Matemática']);

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->callTableAction('create', data: [
            'nombre' => 'MATEMÁTICA',
            'ciclo' => 1,
            'creditos' => 4,
        ])
        ->assertHasTableActionErrors(['nombre']);

    expect(Curso::query()->count())->toBe(1);
});

it('admite el mismo nombre de curso en planes distintos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $primerPlan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();
    $segundoPlan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();
    Curso::factory()->for($primerPlan, 'plan')->create(['nombre' => 'Matemática']);

    $this->actingAs($secretario);

    relationManagerCursos($segundoPlan)
        ->callTableAction('create', data: [
            'nombre' => 'Matemática',
            'ciclo' => 2,
            'creditos' => 4,
        ])
        ->assertHasNoTableActionErrors();

    expect(Curso::query()->where('nombre', 'Matemática')->count())->toBe(2);
});

it('rechaza un ciclo fuera de I a X', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->callTableAction('create', data: [
            'nombre' => 'Curso inválido',
            'ciclo' => 11,
            'creditos' => 4,
        ])
        ->assertHasTableActionErrors(['ciclo']);

    expect(Curso::query()->count())->toBe(0);
});

it('rechaza créditos que no sean enteros entre 1 y 30', function (int $creditos): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->callTableAction('create', data: [
            'nombre' => 'Curso inválido',
            'ciclo' => 1,
            'creditos' => $creditos,
        ])
        ->assertHasTableActionErrors(['creditos']);

    expect(Curso::query()->count())->toBe(0);
})->with([0, 31]);

it('rechaza un nombre de curso repetido al editar dentro del mismo plan', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();
    $curso = Curso::factory()->for($plan, 'plan')->create(['nombre' => 'Comunicación']);
    Curso::factory()->for($plan, 'plan')->create(['nombre' => 'Matemática']);

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->callTableAction('edit', $curso, data: [
            'nombre' => 'matemática',
            'ciclo' => 1,
            'creditos' => 4,
        ])
        ->assertHasTableActionErrors(['nombre']);

    expect($curso->refresh()->nombre)->toBe('Comunicación');
});

it('edita un curso sin cambiar el plan al que pertenece', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $plan = PlanCurricular::factory()->for(ProgramaEstudio::factory(), 'programa')->create();
    $curso = Curso::factory()->for($plan, 'plan')->create([
        'nombre' => 'Comunicación',
        'ciclo' => 1,
        'creditos' => 3,
    ]);

    $this->actingAs($secretario);

    relationManagerCursos($plan)
        ->callTableAction('edit', $curso, data: [
            'nombre' => 'Comunicación Integral',
            'ciclo' => 2,
            'creditos' => 4,
        ])
        ->assertHasNoTableActionErrors();

    $curso->refresh();

    expect($curso->nombre)->toBe('Comunicación Integral')
        ->and($curso->plan_curricular_id)->toBe($plan->getKey())
        ->and($curso->ciclo)->toBe(2)
        ->and($curso->creditos)->toBe(4);
});
