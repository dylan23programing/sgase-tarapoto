<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\Usuarios\UsuarioService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    private ?string $passwordTemporal = null;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            $resultado = app(UsuarioService::class)->crear($data, auth()->user());
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->prefijarErrores($exception));
        }

        $this->passwordTemporal = $resultado['password_temporal'];

        return $resultado['usuario'];
    }

    protected function getCreatedNotification(): ?Notification
    {
        if (blank($this->passwordTemporal)) {
            return parent::getCreatedNotification();
        }

        return Notification::make()
            ->success()
            ->persistent()
            ->title('Usuario creado')
            ->body("Contraseña temporal: {$this->passwordTemporal}. Entréguela al usuario; no se volverá a mostrar.");
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl('index');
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
