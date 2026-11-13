<?php

use App\Filament\Resources\PeriodoAcademicos\PeriodoAcademicoResource;
use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use App\Filament\Resources\ProgramaEstudios\ProgramaEstudioResource;
use App\Models\Curso;
use App\Models\PeriodoAcademico;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite al secretario académico consultar los recursos y bloquea a los demás roles', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();
    $docente = User::factory()->docente()->create();

    foreach ([ProgramaEstudioResource::class, PlanCurricularResource::class, PeriodoAcademicoResource::class] as $resource) {
        $this->actingAs($secretario)
            ->get($resource::getUrl('index'))
            ->assertOk();

        $this->actingAs($administrador)
            ->get($resource::getUrl('index'))
            ->assertForbidden();

        $this->actingAs($docente)
            ->get($resource::getUrl('index'))
            ->assertForbidden();
    }
});

it('rechaza el acceso directo a las páginas de creación y edición para otros roles', function (): void {
    $administrador = User::factory()->administrador()->create();
    $programa = ProgramaEstudio::factory()->create();

    $this->actingAs($administrador)
        ->get(ProgramaEstudioResource::getUrl('create'))
        ->assertForbidden();

    $this->actingAs($administrador)
        ->get(PlanCurricularResource::getUrl('create'))
        ->assertForbidden();

    $this->actingAs($administrador)
        ->get(PeriodoAcademicoResource::getUrl('create'))
        ->assertForbidden();

    $this->actingAs($administrador)
        ->get(ProgramaEstudioResource::getUrl('edit', ['record' => $programa]))
        ->assertForbidden();
});

it('permite al secretario abrir las fichas de los registros académicos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = PlanCurricular::factory()->for($programa, 'programa')->create();
    $periodo = PeriodoAcademico::factory()->create();

    $this->actingAs($secretario)
        ->get(ProgramaEstudioResource::getUrl('view', ['record' => $programa]))
        ->assertOk();

    $this->actingAs($secretario)
        ->get(PlanCurricularResource::getUrl('view', ['record' => $plan]))
        ->assertOk();

    $this->actingAs($secretario)
        ->get(PeriodoAcademicoResource::getUrl('view', ['record' => $periodo]))
        ->assertOk();

    $this->actingAs($secretario)
        ->get(PlanCurricularResource::getUrl('edit', ['record' => $plan]))
        ->assertOk();

    $this->actingAs($secretario)
        ->get(PeriodoAcademicoResource::getUrl('edit', ['record' => $periodo]))
        ->assertOk();
});

it('reserva la consulta, la escritura y las acciones al secretario académico', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();
    $docente = User::factory()->docente()->create();

    $programa = ProgramaEstudio::factory()->create();
    $plan = PlanCurricular::factory()->for($programa, 'programa')->create();
    $curso = Curso::factory()->for($plan, 'plan')->create();
    $periodo = PeriodoAcademico::factory()->create();

    expect($secretario->can('viewAny', ProgramaEstudio::class))->toBeTrue()
        ->and($administrador->can('viewAny', ProgramaEstudio::class))->toBeFalse()
        ->and($docente->can('viewAny', ProgramaEstudio::class))->toBeFalse()
        ->and($secretario->can('create', ProgramaEstudio::class))->toBeTrue()
        ->and($administrador->can('create', ProgramaEstudio::class))->toBeFalse()
        ->and($secretario->can('marcarVigente', $plan))->toBeTrue()
        ->and($administrador->can('marcarVigente', $plan))->toBeFalse()
        ->and($secretario->can('activar', $periodo))->toBeTrue()
        ->and($docente->can('activar', $periodo))->toBeFalse()
        ->and($secretario->can('delete', $programa))->toBeFalse()
        ->and($secretario->can('delete', $plan))->toBeFalse()
        ->and($secretario->can('delete', $curso))->toBeFalse()
        ->and($secretario->can('delete', $periodo))->toBeFalse();
});
