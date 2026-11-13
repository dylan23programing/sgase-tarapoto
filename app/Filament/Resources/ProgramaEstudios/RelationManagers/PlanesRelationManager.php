<?php

namespace App\Filament\Resources\ProgramaEstudios\RelationManagers;

use App\Filament\Actions\MarcarPlanVigenteAction;
use App\Filament\Resources\PlanCurriculars\PlanCurricularResource;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PlanesRelationManager extends RelationManager
{
    protected static string $relationship = 'planes';

    protected static ?string $relatedResource = PlanCurricularResource::class;

    protected static ?string $title = 'Planes curriculares';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->label('Plan curricular')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('vigente')
                    ->label('Vigencia')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Vigente' : 'No vigente')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('cursos_count')
                    ->label('Cursos')
                    ->counts('cursos'),
            ])
            ->filters([
                TernaryFilter::make('vigente')
                    ->label('Vigencia')
                    ->placeholder('Todos')
                    ->trueLabel('Vigentes')
                    ->falseLabel('No vigentes'),
            ])
            ->defaultSort('nombre')
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                MarcarPlanVigenteAction::make(),
            ]);
    }
}
