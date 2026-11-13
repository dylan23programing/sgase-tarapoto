<?php

namespace App\Filament\Resources\Docentes\Pages;

use App\Filament\Resources\Docentes\DocenteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDocente extends CreateRecord
{
    protected static string $resource = DocenteResource::class;

    protected function getRedirectUrl(): string
    {
        return DocenteResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
