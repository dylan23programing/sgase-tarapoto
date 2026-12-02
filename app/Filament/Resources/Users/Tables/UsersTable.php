<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Actions\RestablecerPasswordAction;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('apellidos_y_nombres')
                    ->label('Apellidos y nombres')
                    ->icon('heroicon-o-user')
                    ->weight(FontWeight::Medium)
                    ->getStateUsing(fn (User $record): string => "{$record->apellido_paterno} {$record->apellido_materno}, {$record->nombres}")
                    ->searchable(['apellido_paterno', 'apellido_materno', 'nombres'])
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                        ->orderBy('apellido_paterno', $direction)
                        ->orderBy('apellido_materno', $direction)
                        ->orderBy('nombres', $direction))
                    ->wrap(),
                TextColumn::make('username')
                    ->label('Usuario')
                    ->icon('heroicon-o-at-symbol')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Rol')
                    ->badge()
                    ->color('primary')
                    ->getStateUsing(fn (User $record): ?string => $record->getRoleNames()->first()),
                TextColumn::make('is_active')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->label('Rol')
                    ->relationship('roles', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),
            ])
            ->defaultSort('apellido_paterno')
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('No hay usuarios registrados')
            ->emptyStateDescription('Cree una cuenta para comenzar.')
            ->emptyStateActions([
                CreateAction::make()->icon('heroicon-o-plus')->label('Nuevo usuario'),
            ])
            ->recordActions([
                ViewAction::make()->icon('heroicon-o-eye')->tooltip('Ver usuario'),
                EditAction::make()->icon('heroicon-o-pencil-square')->tooltip('Editar usuario'),
                RestablecerPasswordAction::make(),
                Action::make('cambiarEstado')
                    ->label(fn (User $record): string => $record->is_active ? 'Desactivar' : 'Activar')
                    ->icon(fn (User $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedNoSymbol
                        : Heroicon::OutlinedCheckCircle)
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => (auth()->user()?->can('update', $record) ?? false)
                        && ! $record->is(auth()->user()))
                    ->action(function (User $record): void {
                        try {
                            app(UsuarioService::class)->actualizar(
                                $record,
                                ['is_active' => ! $record->is_active],
                                auth()->user(),
                            );

                            Notification::make()
                                ->success()
                                ->title($record->is_active ? 'Cuenta activada' : 'Cuenta desactivada')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('No se pudo cambiar el estado')
                                ->body(collect($exception->errors())->flatten()->first())
                                ->send();
                        }
                    }),
            ]);
    }
}
