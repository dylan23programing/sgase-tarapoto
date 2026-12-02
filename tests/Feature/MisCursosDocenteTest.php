<?php

use App\Filament\Pages\MisCursos;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite al docente acceder a mis cursos', function (): void {
    $docente = User::factory()->docente()->create();

    $this->actingAs($docente)
        ->get(MisCursos::getUrl())
        ->assertOk();
});

it('no permite a un secretario acceder a mis cursos', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario)
        ->get(MisCursos::getUrl())
        ->assertForbidden();
});
