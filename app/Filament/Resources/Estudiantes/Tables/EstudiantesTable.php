<?php

namespace App\Filament\Resources\Estudiantes\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EstudiantesTable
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
                TextColumn::make('dni')
                    ->label('DNI')
                    ->icon('heroicon-o-identification')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nombre_completo')
                    ->label('Estudiante')
                    ->icon('heroicon-o-user')
                    ->weight(FontWeight::Medium)
                    ->getStateUsing(fn ($record): string => $record->nombreCompleto())
                    ->searchable(query: function ($query, string $search): void {
                        $query->where('apellido_paterno', 'ilike', "%{$search}%")
                            ->orWhere('apellido_materno', 'ilike', "%{$search}%")
                            ->orWhere('nombres', 'ilike', "%{$search}%");
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->orderBy('apellido_paterno', $direction)
                        ->orderBy('apellido_materno', $direction)
                        ->orderBy('nombres', $direction))
                    ->wrap(),
                TextColumn::make('apellido_paterno')
                    ->label('Apellido paterno')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('lg'),
                TextColumn::make('apellido_materno')
                    ->label('Apellido materno')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('lg'),
                TextColumn::make('nombres')
                    ->label('Nombres')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('lg'),
                TextColumn::make('padrones_count')
                    ->label('Secciones')
                    ->icon('heroicon-o-academic-cap')
                    ->counts('padrones')
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->visibleFrom('sm'),
            ])
            ->filters([
                TernaryFilter::make('padrones_count')
                    ->label('Secciones')
                    ->placeholder('Todos')
                    ->trueLabel('Con secciones')
                    ->falseLabel('Sin secciones')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->has('padrones'),
                        false: fn (Builder $query): Builder => $query->doesntHave('padrones'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->defaultSort('apellido_paterno')
            ->emptyStateIcon('heroicon-o-identification')
            ->emptyStateHeading('No hay estudiantes registrados')
            ->emptyStateDescription('Cree la ficha de un estudiante para comenzar.')
            ->emptyStateActions([
                CreateAction::make()->icon('heroicon-o-plus')->label('Nuevo estudiante'),
            ])
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver estudiante'),
                EditAction::make()->icon('heroicon-o-pencil-square')->tooltip('Editar estudiante'),
            ]);
    }
}
