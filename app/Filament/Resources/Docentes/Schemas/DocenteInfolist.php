<?php

namespace App\Filament\Resources\Docentes\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocenteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del docente')
                    ->schema([
                        TextEntry::make('user.dni')
                            ->label('DNI'),
                        TextEntry::make('user.apellido_paterno')
                            ->label('Apellido paterno'),
                        TextEntry::make('user.apellido_materno')
                            ->label('Apellido materno'),
                        TextEntry::make('user.nombres')
                            ->label('Nombres'),
                        TextEntry::make('user.is_active')
                            ->label('Cuenta activa')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Activa' : 'Inactiva')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('cursos_programados_count')
                            ->label('Cursos asignados')
                            ->state(fn ($record): int => $record->cursosProgramados()->count()),
                        TextEntry::make('created_at')
                            ->label('Fecha de alta')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
