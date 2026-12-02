<?php

namespace App\Filament\Resources\Seccions\Schemas;

use App\Enums\Ciclo;
use App\Enums\DenominacionSeccion;
use App\Models\Curso;
use App\Models\PeriodoAcademico;
use App\Models\PlanCurricular;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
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
                Section::make('Contexto académico')
                    ->schema([
                        Select::make('periodo_academico_id')
                            ->label('Periodo académico')
                            ->relationship('periodo', 'identificador')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $set('denominacion', self::denominacionInicial($get));
                            })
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
                    ])
                    ->columns(2),
                Section::make('Ciclo y grupo')
                    ->description('Los cursos del ciclo se agregan automáticamente al guardar. La sección no se puede editar después de crearla.')
                    ->schema([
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
                            ->helperText(fn (Get $get): ?string => blank($get('plan_curricular_id'))
                                ? null
                                : (Curso::query()->where('plan_curricular_id', $get('plan_curricular_id'))->exists()
                                    ? null
                                    : 'El plan seleccionado no tiene cursos registrados.'))
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $set('denominacion', self::denominacionInicial($get));
                            })
                            ->validationMessages([
                                'required' => 'El ciclo es obligatorio.',
                            ]),
                        Select::make('denominacion')
                            ->label('Denominación')
                            ->options(fn (Get $get): array => self::opcionesDenominacion($get))
                            ->default(fn (Get $get): string => self::denominacionInicial($get) ?? DenominacionSeccion::Unica->value)
                            ->required()
                            ->live()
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
                        TextEntry::make('preview')
                            ->label('Vista previa')
                            ->state(function (Get $get): string {
                                $periodo = PeriodoAcademico::query()->find($get('periodo_academico_id'));
                                $programa = ProgramaEstudio::query()->find($get('programa_estudio_id'));
                                $plan = PlanCurricular::query()->find($get('plan_curricular_id'));
                                $ciclo = $get('ciclo');
                                $denominacion = $get('denominacion');

                                $partes = array_filter([
                                    $periodo?->identificador,
                                    $programa?->nombre,
                                    $plan?->nombre,
                                    $ciclo !== null ? Ciclo::from((int) $ciclo)->romano() : null,
                                    $denominacion,
                                ]);

                                return $partes !== [] ? implode(' · ', $partes) : 'Complete los campos para ver la vista previa.';
                            })
                            ->columnSpanFull(),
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
        $existentes = self::denominacionesExistentes($get);

        return match (count($existentes)) {
            0 => DenominacionSeccion::Unica->value,
            1 => (in_array(DenominacionSeccion::A, $existentes, true)
                ? DenominacionSeccion::B
                : DenominacionSeccion::A)->value,
            default => null,
        };
    }

    /**
     * @return array<int, DenominacionSeccion>
     */
    private static function denominacionesExistentes(Get $get): array
    {
        if (blank($get('periodo_academico_id')) || blank($get('plan_curricular_id')) || blank($get('ciclo'))) {
            return [];
        }

        return Seccion::query()
            ->where('periodo_academico_id', $get('periodo_academico_id'))
            ->where('plan_curricular_id', $get('plan_curricular_id'))
            ->where('ciclo', $get('ciclo'))
            ->pluck('denominacion')
            ->map(fn (mixed $value): DenominacionSeccion => $value instanceof DenominacionSeccion ? $value : DenominacionSeccion::from($value))
            ->all();
    }

    private static function gruposExistentes(Get $get): int
    {
        return count(self::denominacionesExistentes($get));
    }
}
