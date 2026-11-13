<?php

namespace App\Filament\Resources\Seccions\Pages;

use App\Filament\Resources\Seccions\SeccionResource;
use App\Services\Secciones\CrearSeccionService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateSeccion extends CreateRecord
{
    protected static string $resource = SeccionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(CrearSeccionService::class)->crear($data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())
                    ->mapWithKeys(fn (array $messages, string $field): array => ["data.{$field}" => $messages])
                    ->all(),
            );
        }
    }

    protected function getRedirectUrl(): string
    {
        return SeccionResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Sección creada';
    }
}
