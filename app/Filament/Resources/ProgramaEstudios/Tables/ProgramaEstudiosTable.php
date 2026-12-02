<?php

namespace App\Filament\Resources\ProgramaEstudios\Tables;

use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProgramaEstudiosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->deferLoading()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('nombre')
                    ->label('Programa')
                    ->icon('heroicon-o-building-library')
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('nombre', 'ilike', "%{$search}%"))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('planes_count')
                    ->label('Planes')
                    ->counts('planes')
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->sortable()
                    ->url(fn ($record): string => PlanCurricularResource::getUrl('index', [
                        'tableFilters' => ['programa_estudio_id' => ['value' => $record->getKey()]],
                    ])),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('con_planes')
                    ->label('Planes asociados')
                    ->placeholder('Todos')
                    ->trueLabel('Con planes')
                    ->falseLabel('Sin planes')
                    ->queries(
                        true: fn ($query) => $query->has('planes'),
                        false: fn ($query) => $query->doesntHave('planes'),
                    ),
            ])
            ->defaultSort('nombre')
            ->emptyStateIcon('heroicon-o-building-library')
            ->emptyStateHeading('No hay programas registrados')
            ->emptyStateDescription('Cree un programa para comenzar la estructura académica.')
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver programa'),
                EditAction::make()->icon('heroicon-o-pencil-square')->tooltip('Editar programa'),
            ]);
    }
}
