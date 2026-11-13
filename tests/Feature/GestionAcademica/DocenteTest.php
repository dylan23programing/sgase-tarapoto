<?php

use App\Filament\Resources\Docentes\DocenteResource;
use App\Filament\Resources\Docentes\Pages\CreateDocente;
use App\Models\Docente;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('crea un perfil docente a partir de una cuenta con rol docente', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $cuenta = User::factory()->docente()->create();

    $this->actingAs($secretario);

    Livewire::test(CreateDocente::class)
        ->fillForm(['user_id' => $cuenta->getKey()])
        ->call('create')
        ->assertHasNoFormErrors();

    $docente = Docente::query()->sole();

    expect($docente->user_id)->toBe($cuenta->getKey())
        ->and($docente->nombreCompleto())->toBe($cuenta->nombreCompleto());
});

it('rechaza una cuenta sin rol docente o que ya tiene perfil docente', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();
    $cuentaConPerfil = User::factory()->docente()->create();
    Docente::factory()->create(['user_id' => $cuentaConPerfil->getKey()]);

    $this->actingAs($secretario);

    Livewire::test(CreateDocente::class)
        ->fillForm(['user_id' => $administrador->getKey()])
        ->call('create')
        ->assertHasFormErrors(['user_id']);

    Livewire::test(CreateDocente::class)
        ->fillForm(['user_id' => $cuentaConPerfil->getKey()])
        ->call('create')
        ->assertHasFormErrors(['user_id']);

    expect(Docente::query()->count())->toBe(1);
});

it('reserva la gestión de docentes al secretario académico', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();
    $docente = Docente::factory()->create();

    $this->actingAs($secretario)->get(DocenteResource::getUrl('index'))->assertOk();
    $this->actingAs($secretario)->get(DocenteResource::getUrl('view', ['record' => $docente]))->assertOk();
    $this->actingAs($administrador)->get(DocenteResource::getUrl('index'))->assertForbidden();
    $this->actingAs($administrador)->get(DocenteResource::getUrl('create'))->assertForbidden();

    expect($secretario->can('create', Docente::class))->toBeTrue()
        ->and($administrador->can('create', Docente::class))->toBeFalse()
        ->and($secretario->can('delete', $docente))->toBeFalse();
});
