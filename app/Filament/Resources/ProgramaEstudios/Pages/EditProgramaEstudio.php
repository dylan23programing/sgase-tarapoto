<?php

namespace App\Filament\Resources\ProgramaEstudios\Pages;

use App\Filament\Resources\ProgramaEstudios\ProgramaEstudioResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class EditProgramaEstudio extends EditRecord
{
    protected static string $resource = ProgramaEstudioResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre del programa ya está registrado.',
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
