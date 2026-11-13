<?php

namespace App\Filament\Resources\PlanCurriculars\Tables;

use App\Filament\Actions\MarcarPlanVigenteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PlanCurricularsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Plan curricular')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('programa.nombre')
                    ->label('Programa')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('vigente')
                    ->label('Vigencia')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Vigente' : 'No vigente')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('cursos_count')
                    ->label('Cursos')
                    ->counts('cursos'),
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
                SelectFilter::make('programa_estudio_id')
                    ->label('Programa')
                    ->relationship('programa', 'nombre')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('vigente')
                    ->label('Vigencia')
                    ->placeholder('Todos')
                    ->trueLabel('Vigentes')
                    ->falseLabel('No vigentes'),
            ])
            ->defaultSort('nombre')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                MarcarPlanVigenteAction::make(),
            ]);
    }
}
