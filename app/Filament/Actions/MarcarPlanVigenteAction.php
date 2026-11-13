<?php

namespace App\Filament\Actions;

use App\Models\PlanCurricular;
use App\Services\Academico\PlanCurricularService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MarcarPlanVigenteAction
{
    public static function make(): Action
    {
        return Action::make('marcarVigente')
            ->label('Marcar como vigente')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Marcar plan como vigente')
            ->modalDescription('El plan vigente anterior dejará de estarlo, pero conservará sus cursos y se mantendrá disponible para consulta.')
            ->visible(fn (PlanCurricular $record): bool => ! $record->vigente
                && (auth()->user()?->can('marcarVigente', $record) ?? false))
            ->action(function (PlanCurricular $record): void {
                Gate::authorize('marcarVigente', $record);

                try {
                    app(PlanCurricularService::class)->marcarVigente($record);

                    Notification::make()
                        ->success()
                        ->title('Plan marcado como vigente')
                        ->body('El plan anterior se conserva disponible para consulta.')
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo cambiar el plan vigente')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();
                }
            });
    }
}
