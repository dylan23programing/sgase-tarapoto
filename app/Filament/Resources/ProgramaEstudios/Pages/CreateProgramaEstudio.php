<?php

namespace App\Filament\Resources\ProgramaEstudios\Pages;

use App\Filament\Resources\ProgramaEstudios\ProgramaEstudioResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class CreateProgramaEstudio extends CreateRecord
{
    protected static string $resource = ProgramaEstudioResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre del programa ya está registrado.',
            ]);
        }
    }
}
