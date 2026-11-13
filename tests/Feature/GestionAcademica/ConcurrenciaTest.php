<?php

use App\Enums\DenominacionSeccion;
use App\Models\Estudiante;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use App\Services\Secciones\AgregarEstudianteService;
use App\Services\Secciones\CrearSeccionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(DatabaseTruncation::class);

beforeEach(function (): void {
    config([
        'database.connections.pgsql_concurrencia' => array_merge(
            config('database.connections.pgsql'),
            ['database' => config('database.connections.pgsql.database')],
        ),
    ]);

    DB::purge('pgsql_concurrencia');
});

afterEach(function (): void {
    $segundaConexion = DB::connection('pgsql_concurrencia');

    if ($segundaConexion->transactionLevel() > 0) {
        $segundaConexion->rollBack();
    }

    $this->truncateTablesForAllConnections();
});

it('serializa el alta simultánea de grupos con el bloqueo del plan', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    $segundaConexion = DB::connection('pgsql_concurrencia');
    $segundaConexion->beginTransaction();
    $segundaConexion->table('planes_curriculares')->where('id', $plan->getKey())->lockForUpdate()->first();

    DB::statement("SET lock_timeout = '200ms'");

    try {
        expect(fn () => app(CrearSeccionService::class)->crear([
            'periodo_academico_id' => $periodo->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 1,
            'denominacion' => DenominacionSeccion::Unica->value,
        ]))->toThrow(QueryException::class);
    } finally {
        $segundaConexion->commit();
        DB::statement('SET lock_timeout = 0');
    }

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
        'denominacion' => DenominacionSeccion::A->value,
    ]);

    expect($primera->refresh()->denominacion)->toBe(DenominacionSeccion::B)
        ->and($segunda->denominacion)->toBe(DenominacionSeccion::A)
        ->and(Seccion::query()->count())->toBe(2);
});

it('impide que dos conexiones agreguen al mismo estudiante a dos secciones del periodo', function (): void {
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
        'denominacion' => DenominacionSeccion::A->value,
    ]);

    $estudiante = Estudiante::factory()->create();

    $segundaConexion = DB::connection('pgsql_concurrencia');
    $segundaConexion->beginTransaction();
    $segundaConexion->table('padron_seccion')->insert([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $primera->getKey(),
        'periodo_academico_id' => $periodo->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::statement("SET lock_timeout = '200ms'");

    try {
        expect(fn () => app(AgregarEstudianteService::class)->agregar([
            'seccion_id' => $segunda->getKey(),
            'estudiante_id' => $estudiante->getKey(),
        ]))->toThrow(QueryException::class);
    } finally {
        $segundaConexion->commit();
        DB::statement('SET lock_timeout = 0');
    }

    expect(fn () => app(AgregarEstudianteService::class)->agregar([
        'seccion_id' => $segunda->getKey(),
        'estudiante_id' => $estudiante->getKey(),
    ]))->toThrow(ValidationException::class);

    expect(PadronSeccion::query()->where('estudiante_id', $estudiante->getKey())->count())->toBe(1);
});
