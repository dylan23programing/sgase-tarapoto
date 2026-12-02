<?php

namespace App\Filament\Resources\Seccions\RelationManagers;

use App\Models\Estudiante;
use App\Models\PadronSeccion;
use App\Models\Seccion;
use App\Services\Secciones\AgregarEstudianteService;
use App\Services\Secciones\EliminarEstudiantePadronService;
use App\Services\Secciones\TrasladarEstudianteService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PadronRelationManager extends RelationManager
{
    protected static string $relationship = 'padron';

    protected static ?string $title = 'Padrón de la sección';

    public function table(Table $table): Table
    {
        $seccion = $this->getOwnerRecord();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->select('padron_seccion.*')
                ->join('estudiantes', 'estudiantes.id', '=', 'padron_seccion.estudiante_id')
                ->orderByRaw('unaccent(lower(estudiantes.apellido_paterno))')
                ->orderByRaw('unaccent(lower(estudiantes.apellido_materno))')
                ->orderByRaw('unaccent(lower(estudiantes.nombres))')
                ->orderBy('estudiantes.dni'))
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('estudiante.dni')
                    ->label('DNI')
                    ->badge()
                    ->color('primary')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $this->buscar($query, 'estudiantes.dni', $search)),
                TextColumn::make('estudiante.nombre_completo')
                    ->label('Estudiante')
                    ->weight(FontWeight::Medium)
                    ->getStateUsing(fn (PadronSeccion $record): string => $record->estudiante?->nombreCompleto() ?? '')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where(function (Builder $q) use ($search): void {
                            foreach (['estudiantes.dni', 'estudiantes.apellido_paterno', 'estudiantes.apellido_materno', 'estudiantes.nombres'] as $column) {
                                $q->orWhereRaw('unaccent(lower('.$column.')) like unaccent(lower(?))', ['%'.addcslashes($search, '%_\\').'%']);
                            }
                        }))
                    ->wrap(),
                TextColumn::make('fecha_primera_calificacion')
                    ->label('Primera calificación')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin calificaciones'),
            ])
            ->headerActions([
                Action::make('agregarEstudiante')
                    ->label('Agregar estudiante')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('success')
                    ->authorize(fn (): bool => auth()->user()?->can('agregarEstudiante', $seccion) ?? false)
                    ->modalHeading('Agregar estudiante al padrón')
                    ->modalSubmitActionLabel('Agregar')
                    ->schema([
                        Select::make('estudiante_id')
                            ->label('Estudiante')
                            ->placeholder('Busque por DNI, apellidos o nombres')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => $this->estudiantesDisponibles($seccion, $search))
                            ->getOptionLabelUsing(fn ($value): ?string => $this->etiquetaEstudiante($value))
                            ->required()
                            ->validationMessages([
                                'required' => 'El estudiante es obligatorio.',
                            ]),
                    ])
                    ->action(function (array $data) use ($seccion): void {
                        Gate::authorize('agregarEstudiante', $seccion);

                        try {
                            app(AgregarEstudianteService::class)->agregar([
                                'seccion_id' => $seccion->getKey(),
                                'estudiante_id' => $data['estudiante_id'],
                            ]);

                            Notification::make()
                                ->success()
                                ->title('Estudiante agregado al padrón')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('No se pudo agregar al estudiante')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->send();
                        }
                    }),
            ])
            ->filters([
                TernaryFilter::make('fecha_primera_calificacion')
                    ->label('Calificaciones')
                    ->placeholder('Todos')
                    ->trueLabel('Con calificaciones')
                    ->falseLabel('Sin calificaciones')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('fecha_primera_calificacion'),
                        false: fn (Builder $query): Builder => $query->whereNull('fecha_primera_calificacion'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('No hay estudiantes en el padrón')
            ->emptyStateDescription('Agregue estudiantes al padrón de esta sección.')
            ->recordActions([
                Action::make('eliminarDelPadron')
                    ->label('Eliminar del padrón')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->authorize(fn (PadronSeccion $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->visible(fn (PadronSeccion $record): bool => $record->fecha_primera_calificacion === null)
                    ->requiresConfirmation()
                    ->modalHeading('Eliminar del padrón')
                    ->modalDescription('El estudiante se retirará del padrón de esta sección. Esta acción no elimina al estudiante del sistema.')
                    ->modalSubmitActionLabel('Eliminar')
                    ->action(function (PadronSeccion $record): void {
                        try {
                            app(EliminarEstudiantePadronService::class)->eliminar($record);

                            Notification::make()
                                ->success()
                                ->title('Estudiante eliminado del padrón')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('No se pudo eliminar del padrón')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->send();
                        }
                    }),
                Action::make('trasladar')
                    ->label('Trasladar')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->color('warning')
                    ->authorize(fn (PadronSeccion $record): bool => auth()->user()?->can('trasladarEstudiante', $record->seccion) ?? false)
                    ->visible(fn (PadronSeccion $record): bool => $record->fecha_primera_calificacion === null)
                    ->modalHeading('Trasladar estudiante')
                    ->modalDescription('El estudiante se retirará del padrón de esta sección y se incorporará al de la sección de destino en una sola operación.')
                    ->modalSubmitActionLabel('Trasladar')
                    ->schema([
                        Select::make('seccion_destino_id')
                            ->label('Sección de destino')
                            ->options(fn (PadronSeccion $record): array => $this->seccionesDestino($record))
                            ->searchable()
                            ->required()
                            ->validationMessages([
                                'required' => 'La sección de destino es obligatoria.',
                            ]),
                    ])
                    ->action(function (PadronSeccion $record, array $data): void {
                        Gate::authorize('trasladarEstudiante', $record->seccion);

                        try {
                            app(TrasladarEstudianteService::class)->trasladar(
                                $record,
                                Seccion::query()->findOrFail($data['seccion_destino_id']),
                            );

                            Notification::make()
                                ->success()
                                ->title('Estudiante trasladado')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('No se pudo trasladar al estudiante')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->send();
                        }
                    }),
            ]);
    }

    private function buscar(Builder $query, string $column, string $search): Builder
    {
        return $query->whereRaw(
            "unaccent(lower({$column})) like unaccent(lower(?))",
            ['%'.addcslashes($search, '%_\\').'%'],
        );
    }

    /**
     * @return array<int, string>
     */
    private function estudiantesDisponibles(Seccion $seccion, string $search): array
    {
        $patron = '%'.addcslashes($search, '%_\\').'%';

        return Estudiante::query()
            ->whereNotIn('id', PadronSeccion::query()
                ->where('periodo_academico_id', $seccion->periodo_academico_id)
                ->select('estudiante_id'))
            ->where(fn (Builder $query): Builder => $query
                ->whereRaw('unaccent(lower(dni)) like unaccent(lower(?))', [$patron])
                ->orWhereRaw('unaccent(lower(apellido_paterno)) like unaccent(lower(?))', [$patron])
                ->orWhereRaw('unaccent(lower(apellido_materno)) like unaccent(lower(?))', [$patron])
                ->orWhereRaw('unaccent(lower(nombres)) like unaccent(lower(?))', [$patron]))
            ->orderByRaw('unaccent(lower(apellido_paterno))')
            ->orderByRaw('unaccent(lower(apellido_materno))')
            ->orderByRaw('unaccent(lower(nombres))')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Estudiante $estudiante): array => [
                $estudiante->getKey() => $estudiante->nombreCompleto().' · DNI '.$estudiante->dni,
            ])
            ->all();
    }

    private function etiquetaEstudiante(mixed $value): ?string
    {
        $estudiante = Estudiante::query()->find($value);

        return $estudiante?->nombreCompleto().' · DNI '.$estudiante?->dni;
    }

    /**
     * @return array<int, string>
     */
    private function seccionesDestino(PadronSeccion $padron): array
    {
        return Seccion::query()
            ->with(['periodo', 'plan.programa'])
            ->where('periodo_academico_id', $padron->periodo_academico_id)
            ->whereKeyNot($padron->seccion_id)
            ->orderBy('plan_curricular_id')
            ->orderBy('ciclo')
            ->orderBy('denominacion')
            ->get()
            ->mapWithKeys(fn (Seccion $seccion): array => [
                $seccion->getKey() => $seccion->codigo(),
            ])
            ->all();
    }
}
