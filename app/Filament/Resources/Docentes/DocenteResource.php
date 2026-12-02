<?php

namespace App\Filament\Resources\Docentes;

use App\Filament\Resources\Docentes\Pages\CreateDocente;
use App\Filament\Resources\Docentes\Pages\ListDocentes;
use App\Filament\Resources\Docentes\Pages\ViewDocente;
use App\Filament\Resources\Docentes\Schemas\DocenteForm;
use App\Filament\Resources\Docentes\Schemas\DocenteInfolist;
use App\Filament\Resources\Docentes\Tables\DocentesTable;
use App\Models\Docente;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DocenteResource extends Resource
{
    protected static ?string $model = Docente::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Gestión académica';

    protected static ?string $navigationLabel = 'Docentes';

    protected static ?string $modelLabel = 'docente';

    protected static ?string $pluralModelLabel = 'docentes';

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return DocenteForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DocenteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocentesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('user')
            ->withCount('cursosProgramados')
            ->withCount(['cursosProgramados as cursos_periodo_activo_count' => fn ($query): Builder => $query->whereHas('seccion.periodo', fn ($periodo): Builder => $periodo->where('activo', true))]);
    }

    public static function getRecordTitle(?Model $record): Htmlable|string|null
    {
        return $record->user?->nombreCompleto();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocentes::route('/'),
            'create' => CreateDocente::route('/create'),
            'view' => ViewDocente::route('/{record}'),
        ];
    }
}
