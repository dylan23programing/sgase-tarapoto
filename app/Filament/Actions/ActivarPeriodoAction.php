<?php

namespace App\Filament\Actions;

use App\Models\PeriodoAcademico;
use App\Services\Academico\PeriodoAcademicoService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ActivarPeriodoAction
{
    public static function make(): Action
    {
        return Action::make('activarPeriodo')
            ->label('Activar periodo')
            ->icon(Heroicon::OutlinedFlag)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Activar periodo académico')
            ->modalDescription(function (PeriodoAcademico $record): string {
                $activo = PeriodoAcademico::query()->where('activo', true)->first();

                $base = 'El periodo activo anterior dejará de estarlo, pero se mantendrá disponible para consulta.';

                if ($activo && $activo->getKey() !== $record->getKey()) {
                    return "Se desactivará el periodo {$activo->identificador}. ".$base;
                }

                return $base;
            })
            ->visible(fn (PeriodoAcademico $record): bool => ! $record->activo
                && (auth()->user()?->can('activar', $record) ?? false))
            ->action(function (PeriodoAcademico $record): void {
                Gate::authorize('activar', $record);

                try {
                    app(PeriodoAcademicoService::class)->activar($record);

                    Notification::make()
                        ->success()
                        ->title('Periodo activado')
                        ->body('El periodo anterior se conserva disponible para consulta.')
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo activar el periodo')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();
                }
            });
    }
}
