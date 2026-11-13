<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Seccions\SeccionResource;
use App\Models\Seccion;
use App\Services\Secciones\EliminarSeccionService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class EliminarSeccionAction
{
    public static function make(bool $redirigirAlListado = false): Action
    {
        return Action::make('eliminarSeccion')
            ->label('Eliminar sección')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Eliminar sección')
            ->modalDescription('Solo se puede eliminar una sección sin estudiantes en el padrón. Los cursos programados de la sección también se eliminarán.')
            ->authorize(fn (Seccion $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->visible(fn (Seccion $record): bool => ($record->padron_count ?? $record->padron()->count()) === 0)
            ->action(function (Seccion $record, Component $livewire) use ($redirigirAlListado): void {
                Gate::authorize('delete', $record);

                try {
                    app(EliminarSeccionService::class)->eliminar($record);

                    Notification::make()
                        ->success()
                        ->title('Sección eliminada')
                        ->send();

                    if ($redirigirAlListado) {
                        $livewire->redirect(SeccionResource::getUrl('index'));
                    }
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo eliminar la sección')
                        ->body(collect($exception->errors())->flatten()->first())
                        ->send();
                }
            });
    }
}
