<?php

namespace App\Filament\Resources\Seccions\Tables;

use App\Enums\Ciclo;
use App\Enums\DenominacionSeccion;
use App\Filament\Actions\EliminarSeccionAction;
use Filament\Actions\CreateAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SeccionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['periodo', 'plan.programa'])
                ->withCount(['padron', 'cursosProgramados', 'cursosProgramados as cursos_sin_docente_count' => fn (Builder $q): Builder => $q->whereNull('docente_id')]))
            ->deferLoading()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('denominacion')
                    ->label('Denominación')
                    ->icon('heroicon-o-tag')
                    ->badge()
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->color(fn ($state): string => $state->value === 'Única' ? 'info' : 'success'),
                TextColumn::make('periodo.identificador')
                    ->label('Periodo')
                    ->icon('heroicon-o-calendar-days')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('plan.programa.nombre')
                    ->label('Programa')
                    ->icon('heroicon-o-building-library')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('plan.nombre')
                    ->label('Plan curricular')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('ciclo')
                    ->label('Ciclo')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano())
                    ->sortable(),
                TextColumn::make('padron_count')
                    ->label('Estudiantes')
                    ->icon('heroicon-o-users')
                    ->counts('padron')
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                TextColumn::make('cursos_programados_count')
                    ->label('Cursos')
                    ->icon('heroicon-o-book-open')
                    ->counts('cursosProgramados')
                    ->description(fn ($record): ?string => ($record->cursos_sin_docente_count ?? 0) > 0
                        ? ($record->cursos_sin_docente_count.' sin docente')
                        : null)
                    ->color(fn ($record): ?string => ($record->cursos_sin_docente_count ?? 0) > 0 ? 'warning' : null)
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('periodo_academico_id')
                    ->label('Periodo')
                    ->relationship('periodo', 'identificador')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('plan_curricular_id')
                    ->label('Plan curricular')
                    ->relationship('plan', 'nombre')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ciclo')
                    ->label('Ciclo')
                    ->options(Ciclo::opciones()),
                SelectFilter::make('denominacion')
                    ->label('Denominación')
                    ->options(DenominacionSeccion::opciones()),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateIcon('heroicon-o-rectangle-group')
            ->emptyStateHeading('No hay secciones registradas')
            ->emptyStateDescription('Cree una sección para comenzar a gestionar el padrón y los cursos.')
            ->emptyStateActions([
                CreateAction::make()->icon('heroicon-o-plus')->label('Nueva sección'),
            ])
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver sección'),
                EliminarSeccionAction::make(),
            ]);
    }
}
