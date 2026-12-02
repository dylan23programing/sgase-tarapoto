<?php

namespace App\Filament\Resources\Seccions\Schemas;

use App\Enums\Ciclo;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SeccionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la sección')
                    ->schema([
                        TextEntry::make('codigo')
                            ->label('Código de la sección')
                            ->state(fn ($record): string => $record->codigo())
                            ->columnSpanFull(),
                        TextEntry::make('periodo.identificador')
                            ->label('Periodo académico')
                            ->icon('heroicon-o-calendar-days'),
                        TextEntry::make('estado_periodo')
                            ->label('Estado del periodo')
                            ->state(fn ($record): string => $record->periodo?->activo ? 'Activo' : 'Inactivo')
                            ->badge()
                            ->color(fn ($record): string => $record->periodo?->activo ? 'success' : 'gray'),
                        TextEntry::make('plan.programa.nombre')
                            ->label('Programa de estudio')
                            ->icon('heroicon-o-building-library'),
                        TextEntry::make('plan.nombre')
                            ->label('Plan curricular')
                            ->icon('heroicon-o-academic-cap'),
                        TextEntry::make('ciclo')
                            ->label('Ciclo')
                            ->icon('heroicon-o-arrow-trending-up')
                            ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano()),
                        TextEntry::make('denominacion')
                            ->label('Denominación')
                            ->badge(),
                        TextEntry::make('padron_count')
                            ->label('Estudiantes en el padrón')
                            ->icon('heroicon-o-users')
                            ->badge()
                            ->color('primary')
                            ->state(fn ($record): int => (int) ($record->padron_count ?? $record->padron()->count())),
                        TextEntry::make('cursos_programados_count')
                            ->label('Cursos programados')
                            ->icon('heroicon-o-book-open')
                            ->badge()
                            ->color('primary')
                            ->state(fn ($record): int => (int) ($record->cursos_programados_count ?? $record->cursosProgramados()->count())),
                        TextEntry::make('docentes_asignados_count')
                            ->label('Docentes asignados')
                            ->icon('heroicon-o-user-circle')
                            ->badge()
                            ->color(fn ($record): string => $record->cursosProgramados()->whereNull('docente_id')->exists() ? 'warning' : 'success')
                            ->state(fn ($record): string => ($record->cursos_programados_count ?? $record->cursosProgramados()->count()) > 0
                                ? $record->cursosProgramados()->whereNotNull('docente_id')->count().' / '.($record->cursos_programados_count ?? $record->cursosProgramados()->count())
                                : '0 / 0'),
                        TextEntry::make('created_at')
                            ->label('Fecha de alta')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
