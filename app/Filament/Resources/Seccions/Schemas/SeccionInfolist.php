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
                            ->label('Periodo académico'),
                        TextEntry::make('plan.programa.nombre')
                            ->label('Programa de estudio'),
                        TextEntry::make('plan.nombre')
                            ->label('Plan curricular'),
                        TextEntry::make('ciclo')
                            ->label('Ciclo')
                            ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano()),
                        TextEntry::make('denominacion')
                            ->label('Denominación')
                            ->badge(),
                        TextEntry::make('padron_count')
                            ->label('Estudiantes en el padrón')
                            ->state(fn ($record): int => $record->padron()->count()),
                        TextEntry::make('cursos_programados_count')
                            ->label('Cursos programados')
                            ->state(fn ($record): int => $record->cursosProgramados()->count()),
                        TextEntry::make('created_at')
                            ->label('Fecha de alta')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
