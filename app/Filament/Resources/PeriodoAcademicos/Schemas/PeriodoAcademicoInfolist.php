<?php

namespace App\Filament\Resources\PeriodoAcademicos\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PeriodoAcademicoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del periodo académico')
                    ->schema([
                        TextEntry::make('identificador')
                            ->label('Identificador')
                            ->icon('heroicon-o-calendar-days'),
                        TextEntry::make('activo')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('fecha_inicio')
                            ->label('Fecha de inicio')
                            ->icon('heroicon-o-play')
                            ->date('d/m/Y'),
                        TextEntry::make('fecha_fin')
                            ->label('Fecha de fin')
                            ->icon('heroicon-o-stop')
                            ->date('d/m/Y'),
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
