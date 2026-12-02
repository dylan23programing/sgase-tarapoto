<?php

namespace App\Filament\Resources\ProgramaEstudios\Schemas;

use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

class ProgramaEstudioInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del programa')
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->schema([
                        TextEntry::make('nombre')
                            ->label('Nombre del programa')
                            ->icon(Heroicon::OutlinedBuildingLibrary)
                            ->weight(FontWeight::Medium),
                        TextEntry::make('planes_count')
                            ->label('Planes curriculares')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->badge()
                            ->color('primary')
                            ->state(fn ($record): int => $record->planes()->count())
                            ->url(fn ($record): string => PlanCurricularResource::getUrl('index', [
                                'tableFilters' => ['programa_estudio_id' => ['value' => $record->getKey()]],
                            ])),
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
