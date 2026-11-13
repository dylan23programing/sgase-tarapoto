<?php

use App\Enums\DenominacionSeccion;
use App\Filament\Resources\Seccions\Pages\CreateSeccion;
use App\Filament\Resources\Seccions\Pages\ListSeccions;
use App\Filament\Resources\Seccions\SeccionResource;
use App\Models\CursoProgramado;
use App\Models\Estudiante;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Secciones\CrearSeccionService;
use App\Services\Secciones\EliminarSeccionService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('crea la primera sección como única y agrega los cursos del ciclo', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, ciclo: 3, cantidad: 3);
    $periodo = PeriodoAcademico::factory()->create(['activo' => false]);

    $this->actingAs($secretario);

    Livewire::test(CreateSeccion::class)
        ->fillForm([
            'periodo_academico_id' => $periodo->getKey(),
            'programa_estudio_id' => $programa->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 3,
            'denominacion' => DenominacionSeccion::Unica->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $seccion = Seccion::query()->sole();

    expect($seccion->denominacion)->toBe(DenominacionSeccion::Unica)
        ->and($seccion->ciclo)->toBe(3)
        ->and($seccion->periodo_academico_id)->toBe($periodo->getKey())
        ->and($seccion->plan_curricular_id)->toBe($plan->getKey())
        ->and($seccion->cursosProgramados()->count())->toBe(3)
        ->and($seccion->cursosProgramados()->whereNull('docente_id')->count())->toBe(3)
        ->and($seccion->cursosProgramados()->where('plan_curricular_id', $plan->getKey())->count())->toBe(3);
});

it('convierte el grupo único en A y B conservando el padrón y los cursos del primero', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, ciclo: 1, cantidad: 2);
    $periodo = PeriodoAcademico::factory()->create();
    $estudiante = Estudiante::factory()->create();

    $primera = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);

    PadronSeccion::factory()->create([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $primera->getKey(),
        'periodo_academico_id' => $periodo->getKey(),
    ]);

    $segunda = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::A->value,
    ]);

    expect($primera->refresh()->denominacion)->toBe(DenominacionSeccion::B)
        ->and($segunda->denominacion)->toBe(DenominacionSeccion::A)
        ->and($primera->padron()->count())->toBe(1)
        ->and($primera->cursosProgramados()->count())->toBe(2)
        ->and($segunda->cursosProgramados()->count())->toBe(2)
        ->and($segunda->padron()->count())->toBe(0);
});

it('asigna la letra restante cuando el formulario obsoleto envía única', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    $primera = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);

    $segunda = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);

    expect($primera->refresh()->denominacion)->toBe(DenominacionSeccion::A)
        ->and($segunda->denominacion)->toBe(DenominacionSeccion::B);
});

it('rechaza un tercer grupo para el mismo periodo, plan y ciclo', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    foreach ([DenominacionSeccion::Unica, DenominacionSeccion::A] as $denominacion) {
        app(CrearSeccionService::class)->crear([
            'periodo_academico_id' => $periodo->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 1,
            'denominacion' => $denominacion->value,
        ]);
    }

    expect(fn () => app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::A->value,
    ]))->toThrow(ValidationException::class);

    expect(Seccion::query()->count())->toBe(2);
});

it('rechaza un ciclo sin cursos y un plan de otro programa', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $otroPrograma = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, ciclo: 1);
    $periodo = PeriodoAcademico::factory()->create();

    expect(fn () => app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 2,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'programa_estudio_id' => $otroPrograma->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]))->toThrow(ValidationException::class);

    expect(Seccion::query()->count())->toBe(0);
});

it('muestra el error del ciclo en el formulario cuando no tiene cursos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, ciclo: 1);
    $periodo = PeriodoAcademico::factory()->create();

    $this->actingAs($secretario);

    Livewire::test(CreateSeccion::class)
        ->fillForm([
            'periodo_academico_id' => $periodo->getKey(),
            'programa_estudio_id' => $programa->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 2,
            'denominacion' => DenominacionSeccion::Unica->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['ciclo']);
});

it('permite preparar secciones en un periodo futuro inactivo', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create(['activo' => false]);

    $this->actingAs($secretario);

    Livewire::test(CreateSeccion::class)
        ->fillForm([
            'periodo_academico_id' => $periodo->getKey(),
            'programa_estudio_id' => $programa->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 1,
            'denominacion' => DenominacionSeccion::Unica->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Seccion::query()->count())->toBe(1);
});

it('elimina una sección vacía junto con sus cursos programados', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, cantidad: 2);
    $periodo = PeriodoAcademico::factory()->create();

    $seccion = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);

    $this->actingAs($secretario);

    Livewire::test(ListSeccions::class)
        ->callTableAction('eliminarSeccion', $seccion)
        ->assertNotified();

    expect(Seccion::query()->count())->toBe(0)
        ->and(CursoProgramado::query()->count())->toBe(0);
});

it('no permite eliminar una sección con estudiantes en el padrón', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();
    $seccion = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica->value,
    ]);
    PadronSeccion::factory()->create([
        'estudiante_id' => Estudiante::factory()->create()->getKey(),
        'seccion_id' => $seccion->getKey(),
        'periodo_academico_id' => $periodo->getKey(),
    ]);

    expect(fn () => app(EliminarSeccionService::class)->eliminar($seccion))
        ->toThrow(ValidationException::class);

    expect(Seccion::query()->count())->toBe(1)
        ->and($seccion->cursosProgramados()->count())->toBe(2);
});

it('reserva la gestión de secciones al secretario académico', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();
    $seccion = Seccion::factory()->create([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => DenominacionSeccion::Unica,
    ]);

    $this->actingAs($secretario)->get(SeccionResource::getUrl('index'))->assertOk();
    $this->actingAs($secretario)->get(SeccionResource::getUrl('view', ['record' => $seccion]))->assertOk();
    $this->actingAs($administrador)->get(SeccionResource::getUrl('index'))->assertForbidden();
    $this->actingAs($administrador)->get(SeccionResource::getUrl('create'))->assertForbidden();

    expect($secretario->can('create', Seccion::class))->toBeTrue()
        ->and($administrador->can('create', Seccion::class))->toBeFalse()
        ->and($secretario->can('delete', $seccion))->toBeTrue()
        ->and($administrador->can('delete', $seccion))->toBeFalse();
});
