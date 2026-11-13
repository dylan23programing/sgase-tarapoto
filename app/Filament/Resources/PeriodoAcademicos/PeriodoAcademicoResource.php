<?php

namespace App\Filament\Resources\PeriodoAcademicos;

use App\Filament\Resources\PeriodoAcademicos\Pages\CreatePeriodoAcademico;
use App\Filament\Resources\PeriodoAcademicos\Pages\EditPeriodoAcademico;
use App\Filament\Resources\PeriodoAcademicos\Pages\ListPeriodoAcademicos;
use App\Filament\Resources\PeriodoAcademicos\Pages\ViewPeriodoAcademico;
use App\Filament\Resources\PeriodoAcademicos\Schemas\PeriodoAcademicoForm;
use App\Filament\Resources\PeriodoAcademicos\Schemas\PeriodoAcademicoInfolist;
use App\Filament\Resources\PeriodoAcademicos\Tables\PeriodoAcademicosTable;
use App\Models\PeriodoAcademico;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PeriodoAcademicoResource extends Resource
{
    protected static ?string $model = PeriodoAcademico::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Estructura académica';

    protected static ?string $navigationLabel = 'Periodos académicos';

    protected static ?string $modelLabel = 'periodo académico';

    protected static ?string $pluralModelLabel = 'periodos académicos';

    protected static ?string $recordTitleAttribute = 'identificador';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return PeriodoAcademicoForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PeriodoAcademicoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PeriodoAcademicosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPeriodoAcademicos::route('/'),
            'create' => CreatePeriodoAcademico::route('/create'),
            'view' => ViewPeriodoAcademico::route('/{record}'),
            'edit' => EditPeriodoAcademico::route('/{record}/edit'),
        ];
    }
}
