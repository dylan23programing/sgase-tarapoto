<?php

namespace App\Filament\Resources\ProgramaEstudios\Schemas;

use App\Rules\UnicoSinDistinguirMayusculas;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ProgramaEstudioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del programa')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre del programa')
                            ->required()
                            ->maxLength(150)
                            ->rule(fn (TextInput $component): UnicoSinDistinguirMayusculas => new UnicoSinDistinguirMayusculas(
                                table: 'programas_estudio',
                                ignore: $component->getRecord() instanceof Model ? $component->getRecord() : null,
                                message: 'El nombre del programa ya está registrado.',
                            ))
                            ->validationMessages([
                                'required' => 'El nombre del programa es obligatorio.',
                                'max' => 'El nombre del programa no debe superar los 150 caracteres.',
                            ]),
                    ]),
            ]);
    }
}
