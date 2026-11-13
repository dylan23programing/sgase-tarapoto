<?php

namespace App\Filament\Resources\Seccions\Schemas;

use App\Enums\Ciclo;
use App\Enums\DenominacionSeccion;
use App\Models\Curso;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SeccionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la sección')
                    ->description('Los cursos del ciclo se agregan automáticamente al guardar. La sección no se puede editar después de crearla.')
                    ->schema([
                        Select::make('periodo_academico_id')
                            ->label('Periodo académico')
                            ->relationship('periodo', 'identificador')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->validationMessages([
                                'required' => 'El periodo académico es obligatorio.',
                            ]),
                        Select::make('programa_estudio_id')
                            ->label('Programa de estudio')
                            ->options(fn (): array => ProgramaEstudio::query()
                                ->orderBy('nombre')
                                ->pluck('nombre', 'id')
                                ->all())
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('plan_curricular_id', null);
                                $set('ciclo', null);
                                $set('denominacion', null);
                            })
                            ->validationMessages([
                                'required' => 'El programa de estudio es obligatorio.',
                            ]),
                        Select::make('plan_curricular_id')
                            ->label('Plan curricular')
                            ->options(fn (Get $get): array => PlanCurricular::query()
                                ->where('programa_estudio_id', $get('programa_estudio_id'))
                                ->orderByDesc('vigente')
                                ->orderBy('nombre')
                                ->get()
                                ->mapWithKeys(fn (PlanCurricular $plan): array => [
                                    $plan->getKey() => $plan->nombre.($plan->vigente ? ' (Vigente)' : ' (No vigente)'),
                                ])
                                ->all())
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('ciclo', null);
                                $set('denominacion', null);
                            })
                            ->validationMessages([
                                'required' => 'El plan curricular es obligatorio.',
                            ]),
                        Select::make('ciclo')
                            ->label('Ciclo')
                            ->options(fn (Get $get): array => Curso::query()
                                ->where('plan_curricular_id', $get('plan_curricular_id'))
                                ->distinct()
                                ->orderBy('ciclo')
                                ->pluck('ciclo')
                                ->mapWithKeys(fn (int $ciclo): array => [$ciclo => Ciclo::from($ciclo)->romano()])
                                ->all())
                            ->required()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $set('denominacion', self::denominacionInicial($get));
                            })
                            ->validationMessages([
                                'required' => 'El ciclo es obligatorio.',
                            ]),
                        Select::make('denominacion')
                            ->label('Denominación')
                            ->options(fn (Get $get): array => self::opcionesDenominacion($get))
                            ->default(DenominacionSeccion::Unica->value)
                            ->required()
                            ->native(false)
                            ->disabled(fn (Get $get): bool => self::gruposExistentes($get) >= 2)
                            ->helperText(fn (Get $get): ?string => match (self::gruposExistentes($get)) {
                                1 => 'Ya existe un grupo para este periodo, plan y ciclo. Elija la letra del nuevo grupo; el grupo existente conservará sus estudiantes y cursos.',
                                2 => 'Ya existen dos grupos para este periodo, plan y ciclo. No es posible crear un tercero.',
                                default => null,
                            })
                            ->validationMessages([
                                'required' => 'La denominación de la sección es obligatoria.',
                            ]),
                    ])
                    ->columns(2),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function opcionesDenominacion(Get $get): array
    {
        return match (self::gruposExistentes($get)) {
            0 => [DenominacionSeccion::Unica->value => DenominacionSeccion::Unica->value],
            1 => DenominacionSeccion::opciones(),
            default => [],
        };
    }

    private static function denominacionInicial(Get $get): ?string
    {
        return match (self::gruposExistentes($get)) {
            0 => DenominacionSeccion::Unica->value,
            1 => null,
            default => null,
        };
    }

    private static function gruposExistentes(Get $get): int
    {
        if (blank($get('periodo_academico_id')) || blank($get('plan_curricular_id')) || blank($get('ciclo'))) {
            return 0;
        }

        return Seccion::query()
            ->where('periodo_academico_id', $get('periodo_academico_id'))
            ->where('plan_curricular_id', $get('plan_curricular_id'))
            ->where('ciclo', $get('ciclo'))
            ->count();
    }
}
