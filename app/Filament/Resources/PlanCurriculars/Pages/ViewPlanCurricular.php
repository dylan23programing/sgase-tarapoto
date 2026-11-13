<?php

namespace App\Filament\Resources\PlanCurriculars\Pages;

use App\Filament\Actions\MarcarPlanVigenteAction;
use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPlanCurricular extends ViewRecord
{
    protected static string $resource = PlanCurricularResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            MarcarPlanVigenteAction::make(),
        ];
    }
}
