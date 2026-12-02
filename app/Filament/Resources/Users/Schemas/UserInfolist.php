<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos personales')
                    ->schema([
                        TextEntry::make('username')->label('Nombre de usuario'),
                        TextEntry::make('apellido_paterno')->label('Apellido paterno'),
                        TextEntry::make('apellido_materno')->label('Apellido materno'),
                        TextEntry::make('nombres')->label('Nombres'),
                        TextEntry::make('roles.name')
                            ->label('Rol')
                            ->badge()
                            ->getStateUsing(fn (User $record): ?string => $record->getRoleNames()->first()),
                    ])
                    ->columns(2),
                Section::make('Estado y trazabilidad')
                    ->schema([
                        TextEntry::make('is_active')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Inactivo')
                            ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                        TextEntry::make('must_change_password')
                            ->label('Cambio de contraseña pendiente')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Sí' : 'No')
                            ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                        TextEntry::make('creadoPor.nombre_completo')
                            ->label('Creado por')
                            ->state(fn (User $record): string => $record->creadoPor?->nombreCompleto() ?? '')
                            ->placeholder('Terminal'),
                        TextEntry::make('created_at')
                            ->label('Fecha de alta')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('actualizadoPor.nombre_completo')
                            ->label('Modificado por')
                            ->state(fn (User $record): string => $record->actualizadoPor?->nombreCompleto() ?? '')
                            ->placeholder('Terminal'),
                        TextEntry::make('updated_at')
                            ->label('Última modificación')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
