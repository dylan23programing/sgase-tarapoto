<?php

namespace App\Filament\Resources\Estudiantes\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EstudianteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ficha del estudiante')
                    ->schema([
                        TextEntry::make('dni')
                            ->label('DNI / N.° de matrícula')
                            ->icon('heroicon-o-identification')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('padrones_count')
                            ->label('Secciones vinculadas')
                            ->badge()
                            ->color('primary')
                            ->state(fn ($record): int => (int) ($record->padrones_count ?? $record->padrones()->count())),
                        TextEntry::make('apellido_paterno')
                            ->label('Apellido paterno'),
                        TextEntry::make('apellido_materno')
                            ->label('Apellido materno'),
                        TextEntry::make('nombres')
                            ->label('Nombres'),
                        TextEntry::make('created_at')
                            ->label('Fecha de alta')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('updated_at')
                            ->label('Última modificación')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
