<?php

namespace App\Filament\Resources\PeriodoAcademicos\Pages;

use App\Filament\Actions\ActivarPeriodoAction;
use App\Filament\Resources\PeriodoAcademicos\PeriodoAcademicoResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPeriodoAcademico extends ViewRecord
{
    protected static string $resource = PeriodoAcademicoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ActivarPeriodoAction::make(),
        ];
    }
}
