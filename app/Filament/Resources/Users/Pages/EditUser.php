<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\RestablecerPasswordAction;
use App\Filament\Resources\Users\UserResource;
use App\Services\Usuarios\UsuarioService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            RestablecerPasswordAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role'] = $this->getRecord()->getRoleNames()->first();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(UsuarioService::class)->actualizar($record, $data, auth()->user());
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->prefijarErrores($exception));
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function prefijarErrores(ValidationException $exception): array
    {
        $errores = [];

        foreach ($exception->errors() as $campo => $mensajes) {
            $campo = str_starts_with($campo, 'data.') ? $campo : "data.{$campo}";
            $errores[$campo] = $mensajes;
        }

        return $errores;
    }
}
