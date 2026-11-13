<?php

use App\Filament\Resources\ProgramaEstudios\Pages\CreateProgramaEstudio;
use App\Filament\Resources\ProgramaEstudios\Pages\EditProgramaEstudio;
use App\Filament\Resources\ProgramaEstudios\Pages\ListProgramaEstudios;
use App\Models\ProgramaEstudio;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('crea un programa de estudio desde el panel', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario);

    Livewire::test(CreateProgramaEstudio::class)
        ->fillForm([
            'nombre' => 'Educación Inicial',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect();

    expect(ProgramaEstudio::query()->where('nombre', 'Educación Inicial')->exists())->toBeTrue();
});

it('rechaza un nombre de programa repetido sin distinguir mayúsculas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    ProgramaEstudio::factory()->create(['nombre' => 'Educación Inicial']);

    $this->actingAs($secretario);

    Livewire::test(CreateProgramaEstudio::class)
        ->fillForm([
            'nombre' => 'EDUCACIÓN INICIAL',
        ])
        ->call('create')
        ->assertHasFormErrors(['nombre']);

    expect(ProgramaEstudio::query()->count())->toBe(1);
});

it('edita un programa y rechaza el nombre de otro programa', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $programa = ProgramaEstudio::factory()->create(['nombre' => 'Educación Inicial']);
    ProgramaEstudio::factory()->create(['nombre' => 'Educación Primaria']);

    $this->actingAs($secretario);

    Livewire::test(EditProgramaEstudio::class, ['record' => $programa->getKey()])
        ->fillForm(['nombre' => 'educación primaria'])
        ->call('save')
        ->assertHasFormErrors(['nombre']);

    Livewire::test(EditProgramaEstudio::class, ['record' => $programa->getKey()])
        ->fillForm(['nombre' => 'Educación Inicial Intercultural'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($programa->refresh()->nombre)->toBe('Educación Inicial Intercultural');
});

it('no expone acciones de eliminación en el listado de programas', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    ProgramaEstudio::factory()->create();

    $this->actingAs($secretario);

    Livewire::test(ListProgramaEstudios::class)
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete');
});
