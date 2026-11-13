<?php

use App\Filament\Resources\Estudiantes\EstudianteResource;
use App\Filament\Resources\Estudiantes\Pages\CreateEstudiante;
use App\Filament\Resources\Estudiantes\Pages\EditEstudiante;
use App\Models\Estudiante;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('registra la ficha del estudiante con el DNI como matrícula', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario);

    Livewire::test(CreateEstudiante::class)
        ->fillForm([
            'dni' => '12345678',
            'apellido_paterno' => 'Álvarez',
            'apellido_materno' => 'Zapata',
            'nombres' => 'María',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $estudiante = Estudiante::query()->sole();

    expect($estudiante->dni)->toBe('12345678')
        ->and($estudiante->apellido_paterno)->toBe('Álvarez')
        ->and($estudiante->nombreCompleto())->toBe('Álvarez Zapata, María');
});

it('rechaza un DNI inválido o repetido', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    Estudiante::factory()->create(['dni' => '12345678']);

    $this->actingAs($secretario);

    Livewire::test(CreateEstudiante::class)
        ->fillForm([
            'dni' => '1234567',
            'apellido_paterno' => 'Álvarez',
            'apellido_materno' => 'Zapata',
            'nombres' => 'María',
        ])
        ->call('create')
        ->assertHasFormErrors(['dni']);

    Livewire::test(CreateEstudiante::class)
        ->fillForm([
            'dni' => '12345678',
            'apellido_paterno' => 'Álvarez',
            'apellido_materno' => 'Zapata',
            'nombres' => 'María',
        ])
        ->call('create')
        ->assertHasFormErrors(['dni']);

    expect(Estudiante::query()->count())->toBe(1);
});

it('permite editar los datos del estudiante sin cambiar su DNI por uno repetido', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $estudiante = Estudiante::factory()->create(['dni' => '12345678']);
    Estudiante::factory()->create(['dni' => '87654321']);

    $this->actingAs($secretario);

    Livewire::test(EditEstudiante::class, ['record' => $estudiante->getKey()])
        ->fillForm(['dni' => '87654321'])
        ->call('save')
        ->assertHasFormErrors(['dni']);

    expect($estudiante->refresh()->dni)->toBe('12345678');
});

it('reserva la gestión de estudiantes al secretario académico', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $administrador = User::factory()->administrador()->create();
    $estudiante = Estudiante::factory()->create();

    $this->actingAs($secretario)->get(EstudianteResource::getUrl('index'))->assertOk();
    $this->actingAs($secretario)->get(EstudianteResource::getUrl('view', ['record' => $estudiante]))->assertOk();
    $this->actingAs($administrador)->get(EstudianteResource::getUrl('index'))->assertForbidden();
    $this->actingAs($administrador)->get(EstudianteResource::getUrl('create'))->assertForbidden();

    expect($secretario->can('create', Estudiante::class))->toBeTrue()
        ->and($administrador->can('create', Estudiante::class))->toBeFalse();
});
