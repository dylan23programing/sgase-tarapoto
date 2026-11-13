<?php

namespace App\Filament\Resources\Estudiantes\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EstudiantesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('dni')
                    ->label('DNI')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('apellido_paterno')
                    ->label('Apellido paterno')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('apellido_materno')
                    ->label('Apellido materno')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('nombres')
                    ->label('Nombres')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('padrones_count')
                    ->label('Secciones')
                    ->counts('padrones'),
            ])
            ->defaultSort('apellido_paterno')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
