<?php

namespace App\Filament\Resources\Seccions\Pages;

use App\Filament\Actions\EliminarSeccionAction;
use App\Filament\Resources\Seccions\SeccionResource;
use Filament\Resources\Pages\ViewRecord;

class ViewSeccion extends ViewRecord
{
    protected static string $resource = SeccionResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record?->codigo() ?? 'Sección';
    }

    protected function getHeaderActions(): array
    {
        return [
            EliminarSeccionAction::make(redirigirAlListado: true),
        ];
    }
}
