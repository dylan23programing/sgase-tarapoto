<?php

namespace App\Filament\Resources\Docentes\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DocentesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.dni')
                    ->label('DNI')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.apellido_paterno')
                    ->label('Apellido paterno')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('user.apellido_materno')
                    ->label('Apellido materno')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('user.nombres')
                    ->label('Nombres')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('user.is_active')
                    ->label('Cuenta')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activa' : 'Inactiva')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('cursos_programados_count')
                    ->label('Cursos')
                    ->counts('cursosProgramados'),
            ])
            ->filters([
                TernaryFilter::make('user.is_active')
                    ->label('Cuenta activa')
                    ->placeholder('Todas')
                    ->trueLabel('Activas')
                    ->falseLabel('Inactivas'),
            ])
            ->defaultSort('user.apellido_paterno')
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
