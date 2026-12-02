<?php

namespace App\Filament\Resources\PlanCurriculars\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class PlanCurricularInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del plan curricular')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        TextEntry::make('programa.nombre')
                            ->label('Programa de estudio')
                            ->icon(Heroicon::OutlinedBuildingLibrary),
                        TextEntry::make('nombre')
                            ->label('Nombre del plan')
                            ->icon(Heroicon::OutlinedAcademicCap)
                            ->weight(FontWeight::Medium),
                        TextEntry::make('vigente')
                            ->label('Vigencia')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Vigente' : 'No vigente')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('cursos_count')
                            ->label('Cursos')
                            ->icon(Heroicon::OutlinedBookOpen)
                            ->badge()
                            ->color('primary')
                            ->state(fn ($record): int => (int) ($record->cursos_count ?? $record->cursos()->count())),
                        TextEntry::make('created_at')
                            ->label('Fecha de alta')
                            ->icon(Heroicon::OutlinedCalendar)
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('updated_at')
                            ->label('Última modificación')
                            ->icon(Heroicon::OutlinedClock)
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
