<?php

namespace App\Filament\Resources\PlanCurriculars;

use App\Filament\Resources\PlanCurriculars\Pages\CreatePlanCurricular;
use App\Filament\Resources\PlanCurriculars\Pages\EditPlanCurricular;
use App\Filament\Resources\PlanCurriculars\Pages\ListPlanCurriculars;
use App\Filament\Resources\PlanCurriculars\Pages\ViewPlanCurricular;
use App\Filament\Resources\PlanCurriculars\RelationManagers\CursosRelationManager;
use App\Filament\Resources\PlanCurriculars\Schemas\PlanCurricularForm;
use App\Filament\Resources\PlanCurriculars\Schemas\PlanCurricularInfolist;
use App\Filament\Resources\PlanCurriculars\Tables\PlanCurricularsTable;
use App\Models\PlanCurricular;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PlanCurricularResource extends Resource
{
    protected static ?string $model = PlanCurricular::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Estructura académica';

    protected static ?string $navigationLabel = 'Planes curriculares';

    protected static ?string $modelLabel = 'plan curricular';

    protected static ?string $pluralModelLabel = 'planes curriculares';

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return PlanCurricularForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlanCurricularInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanCurricularsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('cursos');
    }

    public static function getRelations(): array
    {
        return [
            CursosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanCurriculars::route('/'),
            'create' => CreatePlanCurricular::route('/create'),
            'view' => ViewPlanCurricular::route('/{record}'),
            'edit' => EditPlanCurricular::route('/{record}/edit'),
        ];
    }
}
