<?php

namespace App\Filament\Resources\Estudiantes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EstudianteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ficha del estudiante')
                    ->schema([
                        TextInput::make('dni')
                            ->label('DNI')
                            ->helperText('El DNI se usa como número de matrícula.')
                            ->required()
                            ->minLength(8)
                            ->maxLength(8)
                            ->regex('/^\d{8}$/')
                            ->mask('99999999')
                            ->mutateStateForValidationUsing(fn (?string $state): string => trim((string) $state))
                            ->dehydrateStateUsing(fn (?string $state): string => trim((string) $state))
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'required' => 'El DNI es obligatorio.',
                                'regex' => 'El DNI debe tener exactamente 8 dígitos.',
                                'unique' => 'El DNI ya está registrado.',
                            ]),
                        TextInput::make('apellido_paterno')
                            ->label('Apellido paterno')
                            ->required()
                            ->maxLength(100)
                            ->validationMessages([
                                'required' => 'El apellido paterno es obligatorio.',
                                'max' => 'El apellido paterno no debe superar los 100 caracteres.',
                            ]),
                        TextInput::make('apellido_materno')
                            ->label('Apellido materno')
                            ->required()
                            ->maxLength(100)
                            ->validationMessages([
                                'required' => 'El apellido materno es obligatorio.',
                                'max' => 'El apellido materno no debe superar los 100 caracteres.',
                            ]),
                        TextInput::make('nombres')
                            ->label('Nombres')
                            ->required()
                            ->maxLength(100)
                            ->validationMessages([
                                'required' => 'Los nombres son obligatorios.',
                                'max' => 'Los nombres no deben superar los 100 caracteres.',
                            ]),
                    ])
                    ->columns(2),
            ]);
    }
}
