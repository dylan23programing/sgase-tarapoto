<?php

namespace App\Filament\Resources\PeriodoAcademicos\Schemas;

use App\Rules\UnicoSinDistinguirMayusculas;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PeriodoAcademicoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del periodo académico')
                    ->schema([
                        TextInput::make('identificador')
                            ->label('Identificador')
                            ->placeholder('2026-I')
                            ->required()
                            ->maxLength(7)
                            ->regex('/^\d{4}-(I|II)$/i')
                            ->mutateStateForValidationUsing(fn (?string $state): string => Str::upper(trim((string) $state)))
                            ->dehydrateStateUsing(fn (?string $state): string => Str::upper(trim((string) $state)))
                            ->rule(fn (TextInput $component): UnicoSinDistinguirMayusculas => new UnicoSinDistinguirMayusculas(
                                table: 'periodos_academicos',
                                column: 'identificador',
                                ignore: $component->getRecord() instanceof Model ? $component->getRecord() : null,
                                message: 'El identificador del periodo ya está registrado.',
                            ))
                            ->validationMessages([
                                'required' => 'El identificador del periodo es obligatorio.',
                                'max' => 'El identificador no debe superar los 7 caracteres.',
                                'regex' => 'El identificador debe tener el formato YYYY-I o YYYY-II.',
                            ]),
                        DatePicker::make('fecha_inicio')
                            ->label('Fecha de inicio')
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->validationMessages([
                                'required' => 'La fecha de inicio es obligatoria.',
                            ]),
                        DatePicker::make('fecha_fin')
                            ->label('Fecha de fin')
                            ->required()
                            ->displayFormat('d/m/Y')
                            ->afterOrEqual('fecha_inicio')
                            ->native(false)
                            ->validationMessages([
                                'required' => 'La fecha de fin es obligatoria.',
                                'after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
                            ]),
                    ])
                    ->columns(2),
            ]);
    }
}
