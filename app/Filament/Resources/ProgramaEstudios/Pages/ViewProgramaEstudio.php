<?php

namespace App\Filament\Resources\ProgramaEstudios\Pages;

use App\Filament\Resources\ProgramaEstudios\ProgramaEstudioResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProgramaEstudio extends ViewRecord
{
    protected static string $resource = ProgramaEstudioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
