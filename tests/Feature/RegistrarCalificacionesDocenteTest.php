<?php

use App\Filament\Pages\RegistrarCalificaciones;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite al docente acceder a registrar calificaciones', function (): void {
    $docente = User::factory()->docente()->create();

    $this->actingAs($docente)
        ->get(RegistrarCalificaciones::getUrl())
        ->assertOk();
});
