<?php

namespace App\Filament\Resources\ProgramaEstudios\Schemas;

use App\Rules\UnicoSinDistinguirMayusculas;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class ProgramaEstudioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del programa')
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->description('Use el nombre oficial del programa de estudio.')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del programa')
                            ->placeholder('Ej. Educación Inicial')
                            ->helperText('El nombre debe ser único (sin distinguir mayúsculas).')
                            ->prefixIcon(Heroicon::OutlinedPencilSquare)
                            ->required()
                            ->minLength(3)
                            ->maxLength(150)
                            ->autofocus()
                            ->columnSpanFull()
                            ->rule(fn (TextInput $component): UnicoSinDistinguirMayusculas => new UnicoSinDistinguirMayusculas(
                                table: 'programas_estudio',
                                ignore: $component->getRecord() instanceof Model ? $component->getRecord() : null,
                                message: 'El nombre del programa ya está registrado.',
                            ))
                            ->validationMessages([
                                'required' => 'El nombre del programa es obligatorio.',
                                'min' => 'El nombre del programa debe tener al menos 3 caracteres.',
                                'max' => 'El nombre del programa no debe superar los 150 caracteres.',
                            ]),
                    ])
                    ->columns(2),
            ]);
    }
}
