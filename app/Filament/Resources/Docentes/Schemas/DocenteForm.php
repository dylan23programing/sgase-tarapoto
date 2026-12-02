<?php

namespace App\Filament\Resources\Docentes\Schemas;

use App\Enums\Rol;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class DocenteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cuenta institucional')
                    ->description('Seleccione una cuenta existente con rol Docente que aún no tenga un perfil docente.')
                    ->schema([
                        Select::make('user_id')
                            ->label('Cuenta del docente')
                            ->relationship(
                                name: 'user',
                                titleAttribute: 'nombres',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->role(Rol::Docente->value)
                                    ->where('is_active', true)
                                    ->whereDoesntHave('docente'),
                            )
                            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->nombreCompleto())
                            ->searchable(['nombres', 'apellido_paterno', 'apellido_materno'])
                            ->noSearchResultsMessage('No hay cuentas disponibles.')
                            ->searchPrompt('Buscar por apellido o nombre...')
                            ->required()
                            ->native(false)
                            ->validationMessages([
                                'required' => 'La cuenta del docente es obligatoria.',
                                'unique' => 'La cuenta ya tiene un perfil docente.',
                            ]),
                    ])
                    ->columns(1),
            ]);
    }
}
