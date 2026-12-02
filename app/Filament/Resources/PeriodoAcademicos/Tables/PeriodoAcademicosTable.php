<?php

namespace App\Filament\Resources\PeriodoAcademicos\Tables;

use App\Filament\Actions\ActivarPeriodoAction;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PeriodoAcademicosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('identificador')
                    ->label('Periodo')
                    ->icon('heroicon-o-calendar-days')
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('identificador', 'ilike', "%{$search}%"))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->icon('heroicon-o-play')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('fecha_fin')
                    ->label('Fin')
                    ->icon('heroicon-o-stop')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('secciones_count')
                    ->label('Secciones')
                    ->counts('secciones')
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('activo')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('activo')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
            ])
            ->defaultSort('fecha_inicio', 'desc')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('No hay periodos académicos registrados')
            ->emptyStateDescription('Cree un periodo para comenzar.')
            ->emptyStateActions([
                CreateAction::make()->icon('heroicon-o-plus')->label('Nuevo periodo'),
            ])
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver periodo'),
                EditAction::make()->icon('heroicon-o-pencil-square')->tooltip('Editar periodo'),
                ActivarPeriodoAction::make(),
            ]);
    }
}
