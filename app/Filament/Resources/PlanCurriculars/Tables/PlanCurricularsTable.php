<?php

namespace App\Filament\Resources\PlanCurriculars\Tables;

use App\Filament\Actions\MarcarPlanVigenteAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlanCurricularsTable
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
                    ->label('Plan curricular')
                    ->icon('heroicon-o-academic-cap')
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('nombre', 'ilike', "%{$search}%"))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('programa.nombre')
                    ->label('Programa')
                    ->icon('heroicon-o-building-library')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('programa', fn (Builder $q): Builder => $q->where('nombre', 'ilike', "%{$search}%")))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('vigente')
                    ->label('Vigencia')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Vigente' : 'No vigente')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('cursos_count')
                    ->label('Cursos')
                    ->counts('cursos')
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->sortable(),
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
                SelectFilter::make('programa_estudio_id')
                    ->label('Programa')
                    ->relationship('programa', 'nombre')
                    ->searchable(),
                TernaryFilter::make('vigente')
                    ->label('Vigencia')
                    ->placeholder('Todos')
                    ->trueLabel('Vigentes')
                    ->falseLabel('No vigentes'),
            ])
            ->defaultSort('nombre')
            ->emptyStateIcon('heroicon-o-academic-cap')
            ->emptyStateHeading('No hay planes curriculares registrados')
            ->emptyStateDescription('Cree un plan curricular para comenzar.')
            ->emptyStateActions([CreateAction::make()->icon('heroicon-o-plus')])
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver plan'),
                EditAction::make()->icon('heroicon-o-pencil-square')->tooltip('Editar plan'),
                MarcarPlanVigenteAction::make(),
                DeleteAction::make()->icon('heroicon-o-trash')->tooltip('Eliminar plan'),
            ]);
    }
}
