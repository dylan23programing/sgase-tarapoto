<?php

namespace App\Filament\Resources\ProgramaEstudios;

use App\Filament\Resources\ProgramaEstudios\Pages\CreateProgramaEstudio;
use App\Filament\Resources\ProgramaEstudios\Pages\EditProgramaEstudio;
use App\Filament\Resources\ProgramaEstudios\Pages\ListProgramaEstudios;
use App\Filament\Resources\ProgramaEstudios\Pages\ViewProgramaEstudio;
use App\Filament\Resources\ProgramaEstudios\RelationManagers\PlanesRelationManager;
use App\Filament\Resources\ProgramaEstudios\Schemas\ProgramaEstudioForm;
use App\Filament\Resources\ProgramaEstudios\Schemas\ProgramaEstudioInfolist;
use App\Filament\Resources\ProgramaEstudios\Tables\ProgramaEstudiosTable;
use App\Models\ProgramaEstudio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProgramaEstudioResource extends Resource
{
    protected static ?string $model = ProgramaEstudio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Estructura académica';

    protected static ?string $navigationLabel = 'Programas';

    protected static ?string $modelLabel = 'programa de estudio';

    protected static ?string $pluralModelLabel = 'programas de estudio';

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ProgramaEstudioForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProgramaEstudioInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProgramaEstudiosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            PlanesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProgramaEstudios::route('/'),
            'create' => CreateProgramaEstudio::route('/create'),
            'view' => ViewProgramaEstudio::route('/{record}'),
            'edit' => EditProgramaEstudio::route('/{record}/edit'),
        ];
    }
}
