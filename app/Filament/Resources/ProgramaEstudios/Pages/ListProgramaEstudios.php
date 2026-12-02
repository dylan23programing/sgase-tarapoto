<?php

namespace App\Filament\Resources\ProgramaEstudios\Pages;

use App\Filament\Resources\ProgramaEstudios\ProgramaEstudioResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProgramaEstudios extends ListRecords
{
    protected static string $resource = ProgramaEstudioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus')
                ->label('Nuevo programa'),
        ];
    }
}
