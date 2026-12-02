<?php

namespace App\Filament\Pages;

use App\Enums\Ciclo;
use App\Models\CursoProgramado;
use App\Models\User;
use App\Services\Academico\ConfigurarEvaluacionService;
use App\Services\Docentes\ProgresoCursoService;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MisCursos extends Page implements Tables\Contracts\HasTable
{
    public static function canAccess(): bool
    {
        return auth()->user()?->esDocente() ?? false;
    }

    use Tables\Concerns\InteractsWithTable;

    protected static bool $shouldRegisterNavigation = true;

    protected static ?string $navigationLabel = 'Mis cursos';

    protected static string|\UnitEnum|null $navigationGroup = 'Docencia';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $title = 'Mis cursos';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->deferLoading()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                Tables\Columns\TextColumn::make('curso.nombre')
                    ->label('Curso')
                    ->icon('heroicon-o-book-open')
                    ->weight(FontWeight::Medium)
                    ->wrap()
                    ->searchable(),
                Tables\Columns\TextColumn::make('curso.plan.programa.nombre')
                    ->label('Programa')
                    ->icon('heroicon-o-building-library')
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('curso.ciclo')
                    ->label('Ciclo')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano())
                    ->sortable(),
                Tables\Columns\TextColumn::make('seccion.denominacion')
                    ->label('Sección')
                    ->icon('heroicon-o-tag'),
                Tables\Columns\TextColumn::make('seccion.periodo.identificador')
                    ->label('Periodo')
                    ->icon('heroicon-o-calendar-days')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('progreso')
                    ->label('Progreso')
                    ->state(fn (CursoProgramado $record): string => (function () use ($record): string {
                        $p = $this->progreso($record);

                        return $p['completos'].'/'.$p['padron']->count().' ('.$p['porcentaje'].'%)';
                    })()),
                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->state(fn (CursoProgramado $record): string => $this->progreso($record)['estado'])
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Cerrado' => 'gray',
                        'Sin iniciar' => 'info',
                        'Completo' => 'success',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('periodo')
                    ->label('Periodo')
                    ->relationship('seccion.periodo', 'identificador')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('programa')
                    ->label('Programa')
                    ->options(fn (): array => $this->programasAsignados())
                    ->query(fn ($query, $data) => $data['value'] ? $query->whereHas('curso.plan.programa', fn ($q) => $q->where('id', $data['value'])) : $query),
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'sin_iniciar' => 'Sin iniciar',
                        'en_progreso' => 'En progreso',
                        'cerrado' => 'Cerrado',
                    ])
                    ->query(function ($query, array $data) {
                        if (! $data['value']) {
                            return $query;
                        }

                        return match ($data['value']) {
                            'sin_iniciar' => $query->whereNull('primera_calificacion_at'),
                            'cerrado' => $query->whereNotNull('fecha_cierre'),
                            'en_progreso' => $query->whereNotNull('primera_calificacion_at')->whereNull('fecha_cierre'),
                            'completo' => $query->whereNotNull('primera_calificacion_at')->whereNull('fecha_cierre'),
                            default => $query,
                        };
                    }),
            ])
            ->defaultSort('seccion.periodo.identificador', 'desc')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->emptyStateHeading('No tiene cursos asignados')
            ->emptyStateDescription('Cuando se le asignen cursos, aparecerán aquí para configurar y registrar calificaciones.')
            ->recordActions([
                Action::make('configurarEvaluacion')
                    ->label('Configurar evaluación')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->modalHeading('Configurar evaluación del curso')
                    ->modalDescription(fn (CursoProgramado $record): string => 'Curso: '.$record->curso?->nombre.' · '.$record->seccion?->cicloEnRomano().' · '.$record->seccion?->denominacion?->value.' · '.$record->seccion?->periodo?->identificador.'. Selecciona de 1 a 3 competencias y de 1 a 3 criterios por competencia.')
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel('Guardar configuración')
                    ->modalCancelActionLabel('Cancelar')
                    ->visible(fn (CursoProgramado $record): bool => ! $this->tieneCalificacionesVigentes($record)
                        && (auth()->user()?->can('configurarEvaluacion', $record) ?? false))
                    ->fillForm(fn (CursoProgramado $record): array => [
                        'competencias_cantidad' => $record->competencias->isEmpty() ? 1 : $record->competencias->count(),
                        'criterios_1' => $record->competencias->get(0)?->criterios?->count() ?: 1,
                        'criterios_2' => $record->competencias->get(1)?->criterios?->count() ?: 1,
                        'criterios_3' => $record->competencias->get(2)?->criterios?->count() ?: 1,
                    ])
                    ->schema([
                        Select::make('competencias_cantidad')
                            ->label('Competencias')
                            ->options([1 => '1', 2 => '2', 3 => '3'])
                            ->required()
                            ->live(),
                        Select::make('criterios_1')
                            ->label('Competencia 1 — Cantidad de criterios')
                            ->options([1 => '1', 2 => '2', 3 => '3'])
                            ->required()
                            ->visible(fn ($get): bool => (int) $get('competencias_cantidad') >= 1),
                        Select::make('criterios_2')
                            ->label('Competencia 2 — Cantidad de criterios')
                            ->options([1 => '1', 2 => '2', 3 => '3'])
                            ->required()
                            ->visible(fn ($get): bool => (int) $get('competencias_cantidad') >= 2),
                        Select::make('criterios_3')
                            ->label('Competencia 3 — Cantidad de criterios')
                            ->options([1 => '1', 2 => '2', 3 => '3'])
                            ->required()
                            ->visible(fn ($get): bool => (int) $get('competencias_cantidad') >= 3),
                        Placeholder::make('vista_previa')
                            ->label('Vista previa')
                            ->content(function ($get): string {
                                $cantidad = (int) ($get('competencias_cantidad') ?: 1);
                                $partes = collect(range(1, $cantidad))
                                    ->map(fn (int $i): string => 'Competencia '.$i.': '.((int) ($get('criterios_'.$i) ?: 1)).' criterio(s)')
                                    ->implode(' · ');
                                $total = collect(range(1, $cantidad))->sum(fn (int $i): int => (int) ($get('criterios_'.$i) ?: 1));

                                return $partes.' — Total: '.$total.' criterio(s).';
                            }),
                    ])
                    ->action(function (CursoProgramado $record, array $data): void {
                        $usuario = auth()->user();

                        $cantidad = (int) ($data['competencias_cantidad'] ?? 1);
                        $criterios = [];
                        for ($i = 1; $i <= $cantidad; $i++) {
                            $criterios[] = (int) ($data['criterios_'.$i] ?? 1);
                        }

                        try {
                            app(ConfigurarEvaluacionService::class)->configurar($record, [
                                'competencias' => $cantidad,
                                'criterios' => $criterios,
                            ], $usuario);

                            Notification::make()
                                ->success()
                                ->title('Configuración guardada')
                                ->send();
                        } catch (\Throwable $exception) {
                            Notification::make()
                                ->danger()
                                ->title('No se pudo guardar la configuración')
                                ->body($exception->getMessage())
                                ->send();
                        }
                    }),
                Action::make('verConfiguracion')
                    ->label('Ver configuración')
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading('Configuración guardada')
                    ->modalDescription(function (CursoProgramado $record): HtmlString {
                        $lineas = $record->competencias
                            ->map(function ($competencia): string {
                                $cantidad = $competencia->criterios->count();

                                return '• Competencia '.$competencia->posicion.': '.$cantidad.' '.($cantidad === 1 ? 'criterio' : 'criterios');
                            })
                            ->implode('<br>');
                        $total = $record->competencias->sum(fn ($competencia): int => $competencia->criterios->count());

                        return new HtmlString(
                            '<div class="space-y-2">'
                            .'<div class="font-medium text-gray-900 dark:text-white">Resumen de competencias</div>'
                            .'<div class="text-sm text-gray-600 dark:text-gray-300">'.$lineas.'</div>'
                            .'<div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Total: '.$total.' criterio(s).</div>'
                            .'<div class="mt-2 rounded-md border border-amber-200 bg-amber-50 p-2 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-200">'
                            .'Configuración bloqueada: existen calificaciones registradas. Podrá editarse cuando todas vuelvan a «Pendiente».'
                            .'</div>'
                            .'</div>'
                        );
                    })
                    ->modalFooterActions([
                        Action::make('irRegistrarCalificaciones')
                            ->label('Consultar calificaciones')
                            ->icon(Heroicon::OutlinedTableCells)
                            ->color('primary')
                            ->url(fn (CursoProgramado $record): string => RegistrarCalificaciones::getUrl(['cursoId' => $record->getKey()])),
                    ])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->visible(fn (CursoProgramado $record): bool => $this->tieneCalificacionesVigentes($record)),
                Action::make('registrarCalificaciones')
                    ->label('Registrar calificaciones')
                    ->icon(Heroicon::OutlinedTableCells)
                    ->url(fn (CursoProgramado $record): string => RegistrarCalificaciones::getUrl(['cursoId' => $record->getKey()]))
                    ->visible(fn (CursoProgramado $record): bool => (auth()->user()?->can('registrarCalificaciones', $record) ?? false)),
                Action::make('consultarCalificaciones')
                    ->label('Consultar calificaciones')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (CursoProgramado $record): string => RegistrarCalificaciones::getUrl(['cursoId' => $record->getKey()]))
                    ->visible(fn (CursoProgramado $record): bool => $record->estaCerrado()
                        && (auth()->user()?->can('verCalificaciones', $record) ?? false)),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        $usuario = auth()->user();

        if (! $usuario instanceof User || $usuario->docente === null) {
            return CursoProgramado::query()->whereRaw('1 = 0');
        }

        return CursoProgramado::query()
            ->where('docente_id', $usuario->docente->getKey())
            ->with(['curso', 'seccion.periodo', 'competencias.criterios']);
    }

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $progresoCache = [];

    /**
     * @return array<string, mixed>
     */
    public function progreso(CursoProgramado $record): array
    {
        $key = $record->getKey();

        if (! isset($this->progresoCache[$key])) {
            $this->progresoCache[$key] = app(ProgresoCursoService::class)->calcular($record);
        }

        return $this->progresoCache[$key];
    }

    /**
     * @var array<int, bool>
     */
    protected array $calificacionesVigentesCache = [];

    public function tieneCalificacionesVigentes(CursoProgramado $record): bool
    {
        $key = $record->getKey();

        if (! isset($this->calificacionesVigentesCache[$key])) {
            $this->calificacionesVigentesCache[$key] = $record->tieneCalificacionesVigentes();
        }

        return $this->calificacionesVigentesCache[$key];
    }

    /**
     * @return array<int|string, string>
     */
    public function programasAsignados(): array
    {
        $usuario = auth()->user();

        if (! $usuario instanceof User || $usuario->docente === null) {
            return [];
        }

        return CursoProgramado::query()
            ->where('docente_id', $usuario->docente->getKey())
            ->with('curso.plan.programa')
            ->get()
            ->pluck('curso.plan.programa.nombre', 'curso.plan.programa.id')
            ->filter()
            ->unique()
            ->toArray();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
