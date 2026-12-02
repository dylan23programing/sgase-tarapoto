<?php

namespace App\Filament\Resources\PlanCurriculars\RelationManagers;

use App\Enums\Ciclo;
use App\Models\Curso;
use App\Rules\UnicoSinDistinguirMayusculas;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CursosRelationManager extends RelationManager
{
    protected static string $relationship = 'cursos';

    protected static ?string $title = 'Cursos del plan';

    public function form(Schema $schema): Schema
    {
        $planId = $this->getOwnerRecord()->getKey();

        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre del curso')
                    ->required()
                    ->maxLength(150)
                    ->rule(fn (TextInput $component): UnicoSinDistinguirMayusculas => new UnicoSinDistinguirMayusculas(
                        table: 'cursos',
                        conditions: ['plan_curricular_id' => $planId],
                        ignore: $component->getRecord() instanceof Model ? $component->getRecord() : null,
                        message: 'El nombre del curso ya está registrado en este plan.',
                    ))
                    ->validationMessages([
                        'required' => 'El nombre del curso es obligatorio.',
                        'max' => 'El nombre del curso no debe superar los 150 caracteres.',
                    ]),
                Select::make('ciclo')
                    ->label('Ciclo')
                    ->options(Ciclo::opciones())
                    ->required()
                    ->native(false)
                    ->rule(function (Select $component): Closure {
                        return function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                            $curso = $component->getRecord();

                            if (
                                $curso instanceof Curso
                                && $curso->exists
                                && (int) $curso->ciclo !== (int) $value
                                && $curso->cursosProgramados()->exists()
                            ) {
                                $fail('No se puede cambiar el ciclo de un curso que ya está programado en una sección.');
                            }
                        };
                    })
                    ->validationMessages([
                        'required' => 'El ciclo es obligatorio.',
                    ]),
                TextInput::make('creditos')
                    ->label('Créditos')
                    ->required()
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(30)
                    ->rule(function (TextInput $component): Closure {
                        return function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                            $curso = $component->getRecord();

                            if (
                                $curso instanceof Curso
                                && $curso->exists
                                && (int) $curso->creditos !== (int) $value
                                && $curso->cursosProgramados()->exists()
                            ) {
                                $fail('No se pueden cambiar los créditos de un curso que ya está programado en una sección.');
                            }
                        };
                    })
                    ->validationMessages([
                        'required' => 'Los créditos son obligatorios.',
                        'integer' => 'Los créditos deben ser un número entero.',
                        'min' => 'Los créditos deben ser al menos 1.',
                        'max' => 'Los créditos no deben superar 30.',
                    ]),
            ])
            ->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->orderBy('ciclo')
                ->orderByRaw('unaccent(lower(nombre))'))
            ->recordTitleAttribute('nombre')
            ->deferLoading()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('nombre')
                    ->label('Curso')
                    ->icon('heroicon-o-book-open')
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('nombre', 'ilike', "%{$search}%"))
                    ->sortable()
                    ->wrap(),
                TextColumn::make('ciclo')
                    ->label('Ciclo')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->formatStateUsing(fn (int $state): string => Ciclo::from($state)->romano())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('creditos')
                    ->label('Créditos')
                    ->icon('heroicon-o-star')
                    ->numeric()
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ciclo')
                    ->label('Ciclo')
                    ->options(Ciclo::opciones())
                    ->searchable()
                    ->placeholder('Todos'),
            ])
            ->defaultSort('ciclo')
            ->emptyStateIcon('heroicon-o-book-open')
            ->emptyStateHeading('No hay cursos registrados')
            ->emptyStateDescription('Cree el primer curso para este plan.')
            ->headerActions([
                CreateAction::make()->icon('heroicon-o-plus')->label('Nuevo curso'),
            ])
            ->recordActions([
                EditAction::make()->icon('heroicon-o-pencil-square')->tooltip('Editar curso'),
            ]);
    }
}
