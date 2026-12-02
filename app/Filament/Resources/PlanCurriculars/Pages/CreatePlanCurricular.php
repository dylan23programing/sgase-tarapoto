<?php

namespace App\Filament\Resources\PlanCurriculars\Pages;

use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class CreatePlanCurricular extends CreateRecord
{
    protected static string $resource = PlanCurricularResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre del plan ya está registrado en este programa.',
            ]);
        }
    }
}
