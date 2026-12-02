<?php

use App\Filament\Pages\Escritorio;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite al docente acceder al escritorio', function (): void {
    $docente = User::factory()->docente()->create();

    $this->actingAs($docente)
        ->get(Escritorio::getUrl())
        ->assertOk();
});

it('permite al secretario acceder al escritorio', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();

    $this->actingAs($secretario)
        ->get(Escritorio::getUrl())
        ->assertOk();
});
