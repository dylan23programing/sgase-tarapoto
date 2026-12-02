<?php

namespace App\Filament\Resources\Docentes\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocentesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('user')
                ->withCount('cursosProgramados')
                ->orderByRaw('unaccent(lower((select apellido_paterno from users where users.id = docentes.user_id)))'))
            ->deferLoading()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('user.nombre_completo')
                    ->label('Docente')
                    ->icon('heroicon-o-user')
                    ->weight(FontWeight::Medium)
                    ->getStateUsing(fn ($record): string => $record->user?->nombreCompleto() ?? '')
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('user', function ($q) use ($search): void {
                            $q->where('apellido_paterno', 'ilike', "%{$search}%")
                                ->orWhere('apellido_materno', 'ilike', "%{$search}%")
                                ->orWhere('nombres', 'ilike', "%{$search}%");
                        });
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->orderByRaw("unaccent(lower((select apellido_paterno from users where users.id = docentes.user_id))) {$direction}")
                        ->orderByRaw("unaccent(lower((select apellido_materno from users where users.id = docentes.user_id))) {$direction}")
                        ->orderByRaw("unaccent(lower((select nombres from users where users.id = docentes.user_id))) {$direction}"))
                    ->wrap(),
                TextColumn::make('user.is_active')
                    ->label('Cuenta')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activa' : 'Inactiva')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('cursos_periodo_activo_count')
                    ->label('Cursos (periodo activo)')
                    ->badge()
                    ->color('primary')
                    ->alignCenter()
                    ->visibleFrom('sm'),
                TextColumn::make('cursos_programados_count')
                    ->label('Cursos (total)')
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('md'),
                TextColumn::make('created_at')
                    ->label('Alta')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visibleFrom('md'),
            ])
            ->filters([
                TernaryFilter::make('user.is_active')
                    ->label('Cuenta activa')
                    ->placeholder('Todas')
                    ->trueLabel('Activas')
                    ->falseLabel('Inactivas'),
                TernaryFilter::make('cursos_programados_count')
                    ->label('Cursos asignados')
                    ->placeholder('Todos')
                    ->trueLabel('Con cursos')
                    ->falseLabel('Sin cursos')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->has('cursosProgramados'),
                        false: fn (Builder $query): Builder => $query->doesntHave('cursosProgramados'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->emptyStateIcon('heroicon-o-user-group')
            ->emptyStateHeading('No hay docentes registrados')
            ->emptyStateDescription('Cree un perfil docente para comenzar.')
            ->emptyStateActions([
                CreateAction::make()->icon('heroicon-o-plus')->label('Nuevo docente'),
            ])
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver docente'),
            ]);
    }
}
