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
                        TextEntry::make('nombre_completo')
                            ->label('Docente')
                            ->icon('heroicon-o-user')
                            ->state(fn ($record): string => $record->user?->nombreCompleto() ?? ''),
                        TextEntry::make('user.is_active')
                            ->label('Cuenta')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Activa' : 'Inactiva')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('cursos_periodo_activo_count')
                            ->label('Cursos en periodo activo')
                            ->badge()
                            ->color('primary')
                            ->state(fn ($record): int => (int) ($record->cursos_periodo_activo_count ?? 0)),
                        TextEntry::make('cursos_programados_count')
                            ->label('Cursos (total)')
                            ->badge()
                            ->color('gray')
                            ->state(fn ($record): int => (int) ($record->cursos_programados_count ?? $record->cursosProgramados()->count())),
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
