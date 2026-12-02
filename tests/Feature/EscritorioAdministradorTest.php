<?php

use App\Filament\Pages\Escritorio;
use App\Models\Curso;
use App\Models\CursoProgramado;
use App\Models\LoginAttempt;
use App\Models\PeriodoAcademico;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use App\Models\SolicitudReapertura;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite al administrador acceder al escritorio', function (): void {
    $administrador = User::factory()->administrador()->create();

    $this->actingAs($administrador)
        ->get(Escritorio::getUrl())
        ->assertOk()
        ->assertSee('Escritorio')
        ->assertSee('Resumen de administración')
        ->assertSee('Cuentas (Sistema)')
        ->assertSee('Reaperturas pendientes')
        ->assertSee('Cambio de contraseña pendiente')
        ->assertSee('Cuentas por rol')
        ->assertSee('Requieren tu atención')
        ->assertSee('No tienes solicitudes pendientes.');
});

it('muestra solicitudes pendientes en la seccion de atencion', function (): void {
    $administrador = User::factory()->administrador()->create();
    $secretario = User::factory()->secretarioAcademico()->create();

    $periodo = PeriodoAcademico::factory()->create(['activo' => true]);
    $programa = ProgramaEstudio::factory()->create();
    $plan = PlanCurricular::factory()->create(['programa_estudio_id' => $programa->id]);
    $curso = Curso::factory()->create(['plan_curricular_id' => $plan->id]);
    $seccion = Seccion::factory()->create(['periodo_academico_id' => $periodo->id, 'plan_curricular_id' => $plan->id]);
    $cursoProgramado = CursoProgramado::factory()->create([
        'curso_id' => $curso->id,
        'seccion_id' => $seccion->id,
    ]);

    SolicitudReapertura::query()->create([
        'curso_programado_id' => $cursoProgramado->id,
        'estado' => 'pendiente',
        'solicitado_por' => $secretario->id,
        'solicitado_at' => now(),
    ]);

    $this->actingAs($administrador)
        ->get(Escritorio::getUrl())
        ->assertOk()
        ->assertSee('Requieren tu atención')
        ->assertSee($curso->nombre)
        ->assertSee('Revisar');
});

it('muestra la seccion de acceso cuando hay actividad', function (): void {
    $administrador = User::factory()->administrador()->create();

    LoginAttempt::query()->create([
        'username' => 'bloqueado',
        'attempts' => 5,
        'locked_until' => now()->addMinute(),
        'last_attempt_at' => now(),
    ]);

    $this->actingAs($administrador)
        ->get(Escritorio::getUrl())
        ->assertOk()
        ->assertSee('Acceso (últimas 24 horas)');
});

it('no muestra los bloques administrativos al docente', function (): void {
    $docente = User::factory()->docente()->create();

    $this->actingAs($docente)
        ->get(Escritorio::getUrl())
        ->assertOk()
        ->assertDontSee('Cuentas (Sistema)');
});
