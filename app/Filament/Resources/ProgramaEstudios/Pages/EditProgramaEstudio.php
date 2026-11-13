<?php

namespace App\Filament\Resources\ProgramaEstudios\Pages;

use App\Filament\Resources\ProgramaEstudios\ProgramaEstudioResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProgramaEstudio extends EditRecord
{
    protected static string $resource = ProgramaEstudioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
