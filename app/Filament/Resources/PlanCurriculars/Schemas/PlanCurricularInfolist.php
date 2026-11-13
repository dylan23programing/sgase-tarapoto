<?php

namespace App\Filament\Resources\PlanCurriculars\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlanCurricularInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del plan curricular')
                    ->schema([
                        TextEntry::make('programa.nombre')
                            ->label('Programa de estudio'),
                        TextEntry::make('nombre')
                            ->label('Nombre del plan'),
                        TextEntry::make('vigente')
                            ->label('Vigencia')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Vigente' : 'No vigente')
                            ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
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
