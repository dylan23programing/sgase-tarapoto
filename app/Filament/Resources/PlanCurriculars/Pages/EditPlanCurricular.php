<?php

namespace App\Filament\Resources\PlanCurriculars\Pages;

use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanCurricular extends EditRecord
{
    protected static string $resource = PlanCurricularResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }
}
