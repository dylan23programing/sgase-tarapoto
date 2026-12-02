<?php

namespace App\Filament\Resources\Seccions;

use App\Filament\Resources\Seccions\Pages\CreateSeccion;
use App\Filament\Resources\Seccions\Pages\ListSeccions;
use App\Filament\Resources\Seccions\Pages\ViewSeccion;
use App\Filament\Resources\Seccions\RelationManagers\CursosProgramadosRelationManager;
use App\Filament\Resources\Seccions\RelationManagers\PadronRelationManager;
use App\Filament\Resources\Seccions\Schemas\SeccionForm;
use App\Filament\Resources\Seccions\Schemas\SeccionInfolist;
use App\Filament\Resources\Seccions\Tables\SeccionsTable;
use App\Models\Seccion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SeccionResource extends Resource
{
    protected static ?string $model = Seccion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Gestión académica';

    protected static ?string $navigationLabel = 'Secciones';

    protected static ?string $modelLabel = 'sección';

    protected static ?string $pluralModelLabel = 'secciones';

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return SeccionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SeccionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SeccionsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['periodo', 'plan.programa'])
            ->withCount(['padron', 'cursosProgramados', 'cursosProgramados as cursos_sin_docente_count' => fn (Builder $query): Builder => $query->whereNull('docente_id')]);
    }

    public static function getRelations(): array
    {
        return [
            PadronRelationManager::class,
            CursosProgramadosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeccions::route('/'),
            'create' => CreateSeccion::route('/create'),
            'view' => ViewSeccion::route('/{record}'),
        ];
    }
}
