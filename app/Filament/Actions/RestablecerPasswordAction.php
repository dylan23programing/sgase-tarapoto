<?php

namespace App\Filament\Actions;

use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Throwable;

class RestablecerPasswordAction
{
    public static function make(): Action
    {
        return Action::make('restablecerPassword')
            ->label('Restablecer contraseña')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Restablecer contraseña')
            ->modalDescription('Se generará una contraseña temporal y se cerrarán todas las sesiones del usuario.')
            ->visible(fn (User $record): bool => auth()->user()?->can('resetPassword', $record) ?? false)
            ->action(function (User $record): void {
                try {
                    $password = app(UsuarioService::class)
                        ->restablecerPassword($record, auth()->user());

                    Notification::make()
                        ->success()
                        ->persistent()
                        ->title('Contraseña temporal generada')
                        ->body("Entregue esta contraseña al usuario: {$password}. No se volverá a mostrar.")
                        ->send();
                } catch (Throwable $exception) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo restablecer la contraseña')
                        ->body($exception->getMessage())
                        ->send();
                }
            });
    }
}
