<?php

use App\Models\ProgramaEstudio;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function insertarPlan(ProgramaEstudio $programa, array $attributes = []): void
{
    DB::table('planes_curriculares')->insert(array_merge([
        'programa_estudio_id' => $programa->getKey(),
        'nombre' => 'Plan de prueba',
        'vigente' => false,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function insertarPeriodo(array $attributes = []): void
{
    DB::table('periodos_academicos')->insert(array_merge([
        'identificador' => '2026-I',
        'fecha_inicio' => '2026-03-01',
        'fecha_fin' => '2026-07-15',
        'activo' => false,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ], $attributes));
}

it('impide nombres de programa repetidos sin distinguir mayúsculas', function (): void {
    ProgramaEstudio::factory()->create(['nombre' => 'Educación Inicial']);

    expect(function (): void {
        DB::transaction(fn () => ProgramaEstudio::factory()->create(['nombre' => 'EDUCACIÓN INICIAL']));
    })->toThrow(UniqueConstraintViolationException::class);
});

it('impide nombres de plan repetidos dentro del programa sin distinguir mayúsculas', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    insertarPlan($programa, ['nombre' => 'Plan Curricular 2026']);

    expect(function () use ($programa): void {
        DB::transaction(fn () => insertarPlan($programa, ['nombre' => 'PLAN CURRICULAR 2026']));
    })->toThrow(UniqueConstraintViolationException::class);
});

it('admite el mismo nombre de plan en programas distintos', function (): void {
    $primerPrograma = ProgramaEstudio::factory()->create();
    $segundoPrograma = ProgramaEstudio::factory()->create();

    insertarPlan($primerPrograma, ['nombre' => 'Plan Curricular 2026']);
    insertarPlan($segundoPrograma, ['nombre' => 'Plan Curricular 2026']);

    expect(DB::table('planes_curriculares')->count())->toBe(2);
});

it('impide dos planes vigentes en el mismo programa', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    insertarPlan($programa, ['nombre' => 'Plan 2025', 'vigente' => true]);

    expect(function () use ($programa): void {
        DB::transaction(fn () => insertarPlan($programa, ['nombre' => 'Plan 2026', 'vigente' => true]));
    })->toThrow(UniqueConstraintViolationException::class);
});

it('admite dos planes vigentes en programas distintos', function (): void {
    $primerPrograma = ProgramaEstudio::factory()->create();
    $segundoPrograma = ProgramaEstudio::factory()->create();

    insertarPlan($primerPrograma, ['nombre' => 'Plan 2025', 'vigente' => true]);
    insertarPlan($segundoPrograma, ['nombre' => 'Plan 2025', 'vigente' => true]);

    expect(DB::table('planes_curriculares')->where('vigente', true)->count())->toBe(2);
});

it('impide nombres de curso repetidos dentro del plan sin distinguir mayúsculas', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    insertarPlan($programa);
    $planId = DB::table('planes_curriculares')->value('id');

    DB::table('cursos')->insert([
        'plan_curricular_id' => $planId,
        'nombre' => 'Matemática',
        'ciclo' => 1,
        'creditos' => 4,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ]);

    expect(function () use ($planId): void {
        DB::transaction(fn () => DB::table('cursos')->insert([
            'plan_curricular_id' => $planId,
            'nombre' => 'MATEMÁTICA',
            'ciclo' => 1,
            'creditos' => 4,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]));
    })->toThrow(UniqueConstraintViolationException::class);
});

it('rechaza ciclos y créditos fuera de rango en la base de datos', function (array $datos): void {
    $programa = ProgramaEstudio::factory()->create();
    insertarPlan($programa);
    $planId = DB::table('planes_curriculares')->value('id');

    expect(function () use ($planId, $datos): void {
        DB::transaction(fn () => DB::table('cursos')->insert(array_merge([
            'plan_curricular_id' => $planId,
            'nombre' => 'Curso inválido',
            'ciclo' => 1,
            'creditos' => 4,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ], $datos)));
    })->toThrow(QueryException::class);
})->with([
    'ciclo cero' => [['ciclo' => 0]],
    'ciclo once' => [['ciclo' => 11]],
    'créditos cero' => [['creditos' => 0]],
    'créditos treinta y uno' => [['creditos' => 31]],
]);

it('impide identificadores de periodo repetidos y fuera de formato', function (array $attributes): void {
    insertarPeriodo(['identificador' => '2026-I']);

    expect(function () use ($attributes): void {
        DB::transaction(fn () => insertarPeriodo($attributes));
    })->toThrow(QueryException::class);
})->with([
    'duplicado exacto' => [['identificador' => '2026-I']],
    'minúsculas' => [['identificador' => '2026-ii']],
    'semestre inválido' => [['identificador' => '2026-III']],
    'formato corto' => [['identificador' => '26-I']],
]);

it('impide una fecha de fin anterior a la fecha de inicio', function (): void {
    expect(function (): void {
        DB::transaction(fn () => insertarPeriodo([
            'identificador' => '2026-II',
            'fecha_inicio' => '2026-07-15',
            'fecha_fin' => '2026-03-01',
        ]));
    })->toThrow(QueryException::class);
});

it('admite fechas de inicio y fin iguales en la base de datos', function (): void {
    insertarPeriodo([
        'identificador' => '2026-I',
        'fecha_inicio' => '2026-03-01',
        'fecha_fin' => '2026-03-01',
    ]);

    expect(DB::table('periodos_academicos')->count())->toBe(1);
});

it('impide dos periodos activos al mismo tiempo', function (): void {
    insertarPeriodo(['identificador' => '2026-I', 'activo' => true]);

    expect(function (): void {
        DB::transaction(fn () => insertarPeriodo(['identificador' => '2026-II', 'activo' => true]));
    })->toThrow(UniqueConstraintViolationException::class);
});
