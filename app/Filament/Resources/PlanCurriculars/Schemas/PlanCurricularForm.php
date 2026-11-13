<?php

namespace App\Filament\Resources\PlanCurriculars\Schemas;

use App\Models\PlanCurricular;
use App\Rules\UnicoSinDistinguirMayusculas;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class PlanCurricularForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del plan curricular')
                    ->schema([
                        Select::make('programa_estudio_id')
                            ->label('Programa de estudio')
                            ->relationship('programa', 'nombre')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->rule(function (Select $component): Closure {
                                return function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                                    $plan = $component->getRecord();

                                    if (
                                        $plan instanceof PlanCurricular
                                        && $plan->exists
                                        && (int) $plan->programa_estudio_id !== (int) $value
                                        && $plan->secciones()->exists()
                                    ) {
                                        $fail('No se puede cambiar el programa de un plan que ya tiene secciones.');
                                    }
                                };
                            })
                            ->validationMessages([
                                'required' => 'El programa de estudio es obligatorio.',
                            ]),
                        TextInput::make('nombre')
                            ->label('Nombre del plan')
                            ->required()
                            ->maxLength(150)
                            ->rule(fn (TextInput $component, Get $get): UnicoSinDistinguirMayusculas => new UnicoSinDistinguirMayusculas(
                                table: 'planes_curriculares',
                                conditions: ['programa_estudio_id' => $get('programa_estudio_id')],
                                ignore: $component->getRecord() instanceof Model ? $component->getRecord() : null,
                                message: 'El nombre del plan ya está registrado en este programa.',
                            ))
                            ->validationMessages([
                                'required' => 'El nombre del plan es obligatorio.',
                                'max' => 'El nombre del plan no debe superar los 150 caracteres.',
                            ]),
                    ])
                    ->columns(2),
            ]);
    }
}
