<?php

use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('impide vincular dos perfiles docentes a la misma cuenta', function (): void {
    $docente = Docente::factory()->create();

    expect(function () use ($docente): void {
        DB::transaction(fn () => Docente::factory()->create(['user_id' => $docente->user_id]));
    })->toThrow(UniqueConstraintViolationException::class);
});

it('exige un DNI de ocho dígitos y único para los estudiantes', function (): void {
    $estudiante = Estudiante::factory()->create(['dni' => '12345678']);

    expect(function (): void {
        DB::transaction(fn () => Estudiante::factory()->create(['dni' => '1234567']));
    })->toThrow(QueryException::class);

    expect(function (): void {
        DB::transaction(fn () => Estudiante::factory()->create(['dni' => 'abcdefgh']));
    })->toThrow(QueryException::class);

    expect(function () use ($estudiante): void {
        DB::transaction(fn () => Estudiante::factory()->create(['dni' => $estudiante->dni]));
    })->toThrow(UniqueConstraintViolationException::class);
});

it('impide secciones repetidas y denominaciones o ciclos fuera de rango', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $periodo = PeriodoAcademico::factory()->create();

    Seccion::factory()->create([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);

    expect(function () use ($periodo, $plan): void {
        DB::transaction(fn () => Seccion::factory()->create([
            'periodo_academico_id' => $periodo->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 1,
            'denominacion' => 'Única',
        ]));
    })->toThrow(UniqueConstraintViolationException::class);

    expect(function () use ($periodo, $plan): void {
        DB::transaction(fn () => DB::table('secciones')->insert([
            'periodo_academico_id' => $periodo->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 1,
            'denominacion' => 'C',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    })->toThrow(QueryException::class);

    expect(function () use ($periodo, $plan): void {
        DB::transaction(fn () => DB::table('secciones')->insert([
            'periodo_academico_id' => $periodo->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'ciclo' => 11,
            'denominacion' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    })->toThrow(QueryException::class);
});

it('impide que un estudiante figure dos veces en el mismo periodo y que el padrón apunte a otro periodo', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa);
    $primerPeriodo = PeriodoAcademico::factory()->create();
    $segundoPeriodo = PeriodoAcademico::factory()->create();

    $primeraSeccion = Seccion::factory()->create([
        'periodo_academico_id' => $primerPeriodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'A',
    ]);
    $segundaSeccion = Seccion::factory()->create([
        'periodo_academico_id' => $primerPeriodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'B',
    ]);
    $seccionDeOtroPeriodo = Seccion::factory()->create([
        'periodo_academico_id' => $segundoPeriodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);

    $estudiante = Estudiante::factory()->create();

    PadronSeccion::factory()->create([
        'estudiante_id' => $estudiante->getKey(),
        'seccion_id' => $primeraSeccion->getKey(),
        'periodo_academico_id' => $primerPeriodo->getKey(),
    ]);

    expect(function () use ($estudiante, $segundaSeccion, $primerPeriodo): void {
        DB::transaction(fn () => PadronSeccion::factory()->create([
            'estudiante_id' => $estudiante->getKey(),
            'seccion_id' => $segundaSeccion->getKey(),
            'periodo_academico_id' => $primerPeriodo->getKey(),
        ]));
    })->toThrow(UniqueConstraintViolationException::class);

    expect(function () use ($estudiante, $seccionDeOtroPeriodo, $primerPeriodo): void {
        DB::transaction(fn () => PadronSeccion::factory()->create([
            'estudiante_id' => $estudiante->getKey(),
            'seccion_id' => $seccionDeOtroPeriodo->getKey(),
            'periodo_academico_id' => $primerPeriodo->getKey(),
        ]));
    })->toThrow(QueryException::class);
});

it('impide programar un curso de otro plan en una sección', function (): void {
    $programa = ProgramaEstudio::factory()->create();
    $plan = crearPlanConCursos($programa, cantidad: 1);
    $otroPlan = crearPlanConCursos($programa, cantidad: 1, vigente: false);
    $periodo = PeriodoAcademico::factory()->create();

    $seccion = Seccion::factory()->create([
        'periodo_academico_id' => $periodo->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'ciclo' => 1,
        'denominacion' => 'Única',
    ]);

    $cursoDelPlan = $plan->cursos()->firstOrFail();
    $cursoDeOtroPlan = $otroPlan->cursos()->firstOrFail();

    expect(function () use ($seccion, $cursoDeOtroPlan, $otroPlan): void {
        DB::transaction(fn () => DB::table('cursos_programados')->insert([
            'seccion_id' => $seccion->getKey(),
            'curso_id' => $cursoDeOtroPlan->getKey(),
            'plan_curricular_id' => $otroPlan->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    })->toThrow(QueryException::class);

    DB::table('cursos_programados')->insert([
        'seccion_id' => $seccion->getKey(),
        'curso_id' => $cursoDelPlan->getKey(),
        'plan_curricular_id' => $plan->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(function () use ($seccion, $cursoDelPlan, $plan): void {
        DB::transaction(fn () => DB::table('cursos_programados')->insert([
            'seccion_id' => $seccion->getKey(),
            'curso_id' => $cursoDelPlan->getKey(),
            'plan_curricular_id' => $plan->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    })->toThrow(UniqueConstraintViolationException::class);
});
