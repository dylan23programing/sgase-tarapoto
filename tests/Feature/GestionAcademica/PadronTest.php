<?php

use App\Filament\Resources\Seccions\Pages\ViewSeccion;
use App\Filament\Resources\Seccions\RelationManagers\PadronRelationManager;
use App\Models\Estudiante;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Secciones\AgregarEstudianteService;
use App\Services\Secciones\CrearSeccionService;
use App\Services\Secciones\TrasladarEstudianteService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function relationManagerPadron(Seccion $seccion)
{
    return Livewire::test(PadronRelationManager::class, [
        'ownerRecord' => $seccion,
        'pageClass' => ViewSeccion::class,
    ]);
}

/**
 * @return array{0: Seccion, 1: Seccion, 2: PeriodoAcademico}
 */
function seccionesDelMismoPeriodo(): array
{
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    $primera = Seccion::factory()->create([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'A',
    ]);
    $segunda = Seccion::factory()->create([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'B',
    ]);

    return [$primera, $segunda, $periodo];
}

it('agrega estudiantes al padrón desde el buscador sin duplicarlos en el periodo', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$seccion] = seccionesDelMismoPeriodo();
    $estudiante = Estudiante::factory()->create(['dni' => '12345678']);

    $this->actingAs($secretario);

    relationManagerPadron($seccion)
        ->callTableAction('agregarEstudiante', data: ['estudiante_id' => $estudiante->getKey()])
        ->assertHasNoTableActionErrors();

    expect($seccion->padron()->count())->toBe(1)
        ->and($seccion->padron()->first()->fecha_primera_calificacion)->toBeNull();

    expect(fn () => app(AgregarEstudianteService::class)->agregar([
        'seccion_id' => $seccion->getKey(),
        'estudiante_id' => $estudiante->getKey(),
    ]))->toThrow(ValidationException::class);

    expect($seccion->padron()->count())->toBe(1);
});

it('muestra el padrón ordenado por apellidos sin distinguir tildes ni mayúsculas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$seccion] = seccionesDelMismoPeriodo();

    $estudiantes = collect([
        ['apellido_paterno' => 'Zapata', 'nombres' => 'Ana'],
        ['apellido_paterno' => 'Álvarez', 'nombres' => 'Luis'],
        ['apellido_paterno' => 'ñahui', 'nombres' => 'Rosa'],
        ['apellido_paterno' => 'Benites', 'nombres' => 'Carlos'],
    ])->map(fn (array $datos): Estudiante => Estudiante::factory()->create($datos));

    $padrones = $estudiantes->map(fn (Estudiante $estudiante): PadronSeccion => PadronSeccion::factory()->create([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $seccion->getKey(),
        'periodo_academico_id' => $seccion->periodo_academico_id,
    ]));

    $this->actingAs($secretario);

    relationManagerPadron($seccion)
        ->assertSeeInOrder(['Álvarez', 'Benites', 'ñahui', 'Zapata'])
        ->searchTable('alvarez')
        ->assertCanSeeTableRecords([$padrones[1]])
        ->assertCanNotSeeTableRecords([$padrones[0], $padrones[2], $padrones[3]]);
});

it('comparte el mismo padrón en todos los cursos de la sección', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, cantidad: 3);
    $periodo = PeriodoAcademico::factory()->create();
    $seccion = app(CrearSeccionService::class)->crear([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);
    $estudiante = Estudiante::factory()->create();

    app(AgregarEstudianteService::class)->agregar([
        'seccion_id' => $seccion->getKey(),
        'estudiante_id' => $estudiante->getKey(),
    ]);

    expect($seccion->cursosProgramados()->count())->toBe(3)
        ->and($seccion->cursosProgramados()->with('seccion.padron')->get()
            ->every(fn ($curso): bool => $curso->seccion->padron->count() === 1
                && $curso->seccion->padron->first()->estudiante_id === $estudiante->getKey()))->toBeTrue();
});

it('traslada al estudiante a otra sección del mismo periodo antes de su primera calificación', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$origen, $destino] = seccionesDelMismoPeriodo();
    $estudiante = Estudiante::factory()->create();
    $padron = PadronSeccion::factory()->create([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $origen->getKey(),
        'periodo_academico_id' => $origen->periodo_academico_id,
    ]);

    $this->actingAs($secretario);

    relationManagerPadron($origen)
        ->callTableAction('trasladar', $padron, ['seccion_destino_id' => $destino->getKey()])
        ->assertHasNoTableActionErrors();

    expect($padron->refresh()->seccion_id)->toBe($destino->getKey())
        ->and($origen->padron()->count())->toBe(0)
        ->and($destino->padron()->count())->toBe(1)
        ->and($padron->periodo_academico_id)->toBe($origen->periodo_academico_id);
});

it('impide trasladar después de la primera calificación, a otro periodo o a la misma sección', function (): void {
    [$origen, $destino] = seccionesDelMismoPeriodo();
    $estudiante = Estudiante::factory()->create();
    $padron = PadronSeccion::factory()->create([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $origen->getKey(),
        'periodo_academico_id' => $origen->periodo_academico_id,
    ]);

    expect(fn () => app(TrasladarEstudianteService::class)->trasladar($padron, $origen))
        ->toThrow(ValidationException::class);

    $otroPeriodo = PeriodoAcademico::factory()->create();
    $seccionDeOtroPeriodo = Seccion::factory()->create([
        'periodo_academico_id' => $otroPeriodo->getKey(),
        'plan_curricular_id' => $origen->plan_curricular_id,
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);

    expect(fn () => app(TrasladarEstudianteService::class)->trasladar($padron, $seccionDeOtroPeriodo))
        ->toThrow(ValidationException::class);

    $padron->forceFill(['fecha_primera_calificacion' => now()])->save();

    expect(fn () => app(TrasladarEstudianteService::class)->trasladar($padron, $destino))
        ->toThrow(ValidationException::class);

    expect($padron->refresh()->seccion_id)->toBe($origen->getKey());
});

it('oculta el traslado cuando el estudiante ya tiene su primera calificación', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    [$origen] = seccionesDelMismoPeriodo();
    $estudiante = Estudiante::factory()->create();
    $padron = PadronSeccion::factory()->conPrimeraCalificacion()->create([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $origen->getKey(),
        'periodo_academico_id' => $origen->periodo_academico_id,
    ]);

    $this->actingAs($secretario);

    relationManagerPadron($origen)
        ->assertTableActionHidden('trasladar', $padron);
});
