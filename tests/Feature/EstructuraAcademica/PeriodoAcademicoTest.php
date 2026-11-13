<?php

use App\Filament\Resources\PeriodoAcademicos\Pages\CreatePeriodoAcademico;
use App\Filament\Resources\PeriodoAcademicos\Pages\ListPeriodoAcademicos;
use App\Models\PeriodoAcademico;
use App\Models\User;
use App\Services\Academico\PeriodoAcademicoService;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('registra un periodo inactivo y guarda el identificador en mayúsculas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario);

    Livewire::test(CreatePeriodoAcademico::class)
        ->fillForm([
            'identificador' => '2026-i',
            'fecha_inicio' => '2026-03-01',
            'fecha_fin' => '2026-07-15',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $periodo = PeriodoAcademico::query()->where('identificador', '2026-I')->firstOrFail();

    expect($periodo->activo)->toBeFalse()
        ->and($periodo->fecha_inicio->toDateString())->toBe('2026-03-01')
        ->and($periodo->fecha_fin->toDateString())->toBe('2026-07-15');
});

it('rechaza un identificador de periodo repetido sin distinguir mayúsculas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    PeriodoAcademico::factory()->create(['identificador' => '2026-I']);

    $this->actingAs($secretario);

    Livewire::test(CreatePeriodoAcademico::class)
        ->fillForm([
            'identificador' => '2026-i',
            'fecha_inicio' => '2026-03-01',
            'fecha_fin' => '2026-07-15',
        ])
        ->call('create')
        ->assertHasFormErrors(['identificador']);

    expect(PeriodoAcademico::query()->count())->toBe(1);
});

it('rechaza identificadores con un formato distinto de YYYY-I o YYYY-II', function (string $identificador): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario);

    Livewire::test(CreatePeriodoAcademico::class)
        ->fillForm([
            'identificador' => $identificador,
            'fecha_inicio' => '2026-03-01',
            'fecha_fin' => '2026-07-15',
        ])
        ->call('create')
        ->assertHasFormErrors(['identificador']);

    expect(PeriodoAcademico::query()->count())->toBe(0);
})->with(['2026-3', '2026-IIV', '26-I', '2026/II']);

it('rechaza una fecha de fin anterior a la fecha de inicio', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario);

    Livewire::test(CreatePeriodoAcademico::class)
        ->fillForm([
            'identificador' => '2026-I',
            'fecha_inicio' => '2026-07-15',
            'fecha_fin' => '2026-03-01',
        ])
        ->call('create')
        ->assertHasFormErrors(['fecha_fin']);

    expect(PeriodoAcademico::query()->count())->toBe(0);
});

it('admite fechas de inicio y fin iguales', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario);

    Livewire::test(CreatePeriodoAcademico::class)
        ->fillForm([
            'identificador' => '2026-I',
            'fecha_inicio' => '2026-03-01',
            'fecha_fin' => '2026-03-01',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(PeriodoAcademico::query()->where('identificador', '2026-I')->exists())->toBeTrue();
});

it('activa un periodo futuro y conserva disponible el periodo anterior', function (): void {
    $periodoActual = PeriodoAcademico::factory()->activo()->create(['identificador' => '2026-I']);
    $periodoFuturo = PeriodoAcademico::factory()->create(['identificador' => '2026-II']);

    app(PeriodoAcademicoService::class)->activar($periodoFuturo);

    expect($periodoFuturo->refresh()->activo)->toBeTrue()
        ->and($periodoActual->refresh()->activo)->toBeFalse()
        ->and(PeriodoAcademico::query()->count())->toBe(2);
});

it('mantiene el resultado al volver a activar el mismo periodo', function (): void {
    $periodo = PeriodoAcademico::factory()->create(['identificador' => '2026-I', 'activo' => true]);

    app(PeriodoAcademicoService::class)->activar($periodo);
    app(PeriodoAcademicoService::class)->activar($periodo);

    expect($periodo->refresh()->activo)->toBeTrue()
        ->and(PeriodoAcademico::query()->where('activo', true)->count())->toBe(1);
});

it('activa un periodo desde el listado y oculta la acción para el periodo ya activo', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $periodoAnterior = PeriodoAcademico::factory()->activo()->create(['identificador' => '2026-I']);
    $periodoNuevo = PeriodoAcademico::factory()->create(['identificador' => '2026-II']);

    $this->actingAs($secretario);

    Livewire::test(ListPeriodoAcademicos::class)
        ->assertTableActionHidden('activarPeriodo', $periodoAnterior)
        ->callTableAction('activarPeriodo', $periodoNuevo)
        ->assertNotified();

    expect($periodoNuevo->refresh()->activo)->toBeTrue()
        ->and($periodoAnterior->refresh()->activo)->toBeFalse();
});

it('conserva el periodo activo anterior cuando falla la transacción', function (): void {
    $periodoActual = PeriodoAcademico::factory()->activo()->create(['identificador' => '2026-I']);
    $periodoBloqueado = PeriodoAcademico::factory()->create(['identificador' => '2026-II']);

    DB::statement("ALTER TABLE periodos_academicos ADD CONSTRAINT periodos_academicos_prueba_check CHECK (NOT (activo AND identificador = '2026-II'))");

    expect(fn () => app(PeriodoAcademicoService::class)->activar($periodoBloqueado))
        ->toThrow(QueryException::class);

    expect($periodoActual->refresh()->activo)->toBeTrue()
        ->and($periodoBloqueado->refresh()->activo)->toBeFalse();
});

it('no expone acciones de eliminación en el listado de periodos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    PeriodoAcademico::factory()->create();

    $this->actingAs($secretario);

    Livewire::test(ListPeriodoAcademicos::class)
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete');
});
