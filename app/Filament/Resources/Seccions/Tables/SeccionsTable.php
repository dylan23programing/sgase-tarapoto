<?php

namespace App\Filament\Resources\Seccions\Tables;

use App\Enums\Ciclo;
use App\Filament\Actions\EliminarSeccionAction;
use App\Models\Seccion;
use Filament\Actions\ViewAction;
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
                ->withCount(['padron', 'cursosProgramados']))
            ->columns([
                TextColumn::make('codigo')
                    ->label('Sección')
                    ->state(fn (Seccion $record): string => $record->codigo())
                    ->wrap(),
                TextColumn::make('periodo.identificador')
                    ->label('Periodo')
                    ->sortable(),
                TextColumn::make('plan.programa.nombre')
                    ->label('Programa')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('plan.nombre')
                    ->label('Plan curricular')
                    ->sortable()
                    ->wrap(),
                TextColumn::make('ciclo')
                    ->label('Ciclo')
                    ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano())
                    ->sortable(),
                TextColumn::make('denominacion')
                    ->label('Denominación')
                    ->badge()
                    ->color(fn ($state): string => $state->value === 'Única' ? 'info' : 'success'),
                TextColumn::make('padron_count')
                    ->label('Estudiantes')
                    ->counts('padron'),
                TextColumn::make('cursos_programados_count')
                    ->label('Cursos')
                    ->counts('cursosProgramados'),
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
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make(),
                EliminarSeccionAction::make(),
            ]);
    }
}
