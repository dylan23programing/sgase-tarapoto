<?php

namespace App\Filament\Resources\PlanCurriculars\Pages;

use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class EditPlanCurricular extends EditRecord
{
    protected static string $resource = PlanCurricularResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'nombre' => 'El nombre del plan ya está registrado en este programa.',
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
