<?php

namespace App\Filament\Pages;

use App\Models\CursoProgramado;
use App\Models\User;
use App\Services\Academico\ConfigurarEvaluacionService;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MisCursos extends Page implements Tables\Contracts\HasTable
{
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
            ->columns([
                Tables\Columns\TextColumn::make('curso.nombre')
                    ->label('Curso')
                    ->wrap(),
                Tables\Columns\TextColumn::make('seccion.denominacion')
                    ->label('Sección'),
                Tables\Columns\TextColumn::make('seccion.periodo.identificador')
                    ->label('Periodo'),
            ])
            ->recordActions([
                Action::make('configurarEvaluacion')
                    ->label('Configurar evaluación')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->visible(fn (CursoProgramado $record): bool => ! $record->tienePrimeraCalificacion()
                        && (auth()->user()?->can('configurarEvaluacion', $record) ?? false))
                    ->schema([
                        Repeater::make('competencias_detalle')
                            ->label('Competencias')
                            ->schema([
                                Select::make('criterios')
                                    ->label('Criterios de esta competencia')
                                    ->options([1 => '1', 2 => '2', 3 => '3'])
                                    ->required(),
                            ])
                            ->minItems(1)
                            ->maxItems(3)
                            ->required()
                            ->defaultItems(1),
                    ])
                    ->action(function (CursoProgramado $record, array $data): void {
                        $usuario = auth()->user();

                        $detalle = $data['competencias_detalle'] ?? [];
                        $cantidades = count($detalle);
                        $criterios = array_values(array_map(
                            static fn (array $item): int => (int) ($item['criterios'] ?? 1),
                            $detalle
                        ));

                        try {
                            app(ConfigurarEvaluacionService::class)->configurar($record, [
                                'competencias' => $cantidades,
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
                    ->modalDescription(fn (CursoProgramado $record): string => $record->competencias
                        ->map(fn ($competencia): string => 'Competencia '.$competencia->posicion.': '.$competencia->criterios->count().' criterios')
                        ->implode(' · '))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->visible(fn (CursoProgramado $record): bool => $record->tienePrimeraCalificacion()),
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
            ->with(['curso', 'seccion.periodo']);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }
}
