<?php

namespace App\Filament\Resources\Seccions\RelationManagers;

use App\Enums\Ciclo;
use App\Models\CursoProgramado;
use App\Models\Docente;
use App\Services\Secciones\AsignarDocenteService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CursosProgramadosRelationManager extends RelationManager
{
    protected static string $relationship = 'cursosProgramados';

    protected static ?string $title = 'Cursos programados';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->select('cursos_programados.*')
                ->with(['curso', 'docente.user', 'seccion.periodo', 'seccion.plan.programa'])
                ->join('cursos', 'cursos.id', '=', 'cursos_programados.curso_id')
                ->orderBy('cursos.ciclo')
                ->orderByRaw('unaccent(lower(cursos.nombre))'))
            ->columns([
                TextColumn::make('curso.nombre')
                    ->label('Curso')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('curso.ciclo')
                    ->label('Ciclo')
                    ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano()),
                TextColumn::make('curso.creditos')
                    ->label('Créditos')
                    ->numeric(),
                TextColumn::make('docente_nombre')
                    ->label('Docente responsable')
                    ->state(fn (CursoProgramado $record): ?string => $record->docente?->nombreCompleto())
                    ->placeholder('Docente por asignar')
                    ->color(fn (?string $state): string => $state === null ? 'warning' : 'gray')
                    ->wrap(),
                TextColumn::make('fecha_cierre')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state === null ? 'Abierto' : 'Cerrado')
                    ->color(fn ($state): string => $state === null ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('asignarDocente')
                    ->label('Asignar docente')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->color('primary')
                    ->authorize(fn (CursoProgramado $record): bool => auth()->user()?->can('asignarDocente', $record) ?? false)
                    ->visible(fn (CursoProgramado $record): bool => ! $record->estaCerrado())
                    ->modalHeading('Asignar docente responsable')
                    ->modalDescription('El docente podrá registrar y editar las calificaciones de este curso mientras permanezca abierto.')
                    ->modalSubmitActionLabel('Guardar')
                    ->schema([
                        Select::make('docente_id')
                            ->label('Docente')
                            ->options(fn (): array => $this->docentesActivos())
                            ->getOptionLabelUsing(fn ($value): ?string => Docente::query()->with('user')->find($value)?->nombreCompleto())
                            ->searchable()
                            ->required()
                            ->validationMessages([
                                'required' => 'El docente es obligatorio.',
                            ]),
                    ])
                    ->action(function (CursoProgramado $record, array $data): void {
                        Gate::authorize('asignarDocente', $record);

                        try {
                            app(AsignarDocenteService::class)->asignar($record, [
                                'docente_id' => $data['docente_id'],
                            ]);

                            Notification::make()
                                ->success()
                                ->title('Docente asignado')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('No se pudo asignar al docente')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->send();
                        }
                    }),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private function docentesActivos(): array
    {
        return Docente::query()
            ->with('user')
            ->whereHas('user', fn (Builder $query): Builder => $query->where('is_active', true))
            ->get()
            ->sortBy(fn (Docente $docente): string => $docente->user->nombreCompleto())
            ->mapWithKeys(fn (Docente $docente): array => [
                $docente->getKey() => $docente->nombreCompleto(),
            ])
            ->all();
    }
}
