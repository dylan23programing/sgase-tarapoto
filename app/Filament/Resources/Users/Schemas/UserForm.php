<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Rol;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos personales')
                    ->schema([
                        TextInput::make('dni')
                            ->label('DNI')
                            ->required()
                            ->minLength(8)
                            ->maxLength(8)
                            ->regex('/^\d{8}$/')
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'regex' => 'El DNI debe tener exactamente 8 dígitos.',
                            ]),
                        TextInput::make('apellido_paterno')
                            ->label('Apellido paterno')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('apellido_materno')
                            ->label('Apellido materno')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('nombres')
                            ->label('Nombres')
                            ->required()
                            ->maxLength(100),
                    ])
                    ->columns(2),
                Section::make('Acceso al sistema')
                    ->schema([
                        TextInput::make('username')
                            ->label('Nombre de usuario')
                            ->required()
                            ->minLength(4)
                            ->maxLength(30)
                            ->regex('/^[A-Za-z0-9._]+$/')
                            ->dehydrateStateUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, TextInput $component): Unique => $rule
                                    ->where(fn ($query) => $query->whereRaw(
                                        'lower(username) = ?',
                                        [Str::lower(trim((string) $component->getState()))],
                                    )),
                            )
                            ->validationMessages([
                                'min' => 'El nombre de usuario debe tener al menos 4 caracteres.',
                                'max' => 'El nombre de usuario no debe superar los 30 caracteres.',
                                'regex' => 'El nombre de usuario solo admite letras de la a a la z, números, puntos y guiones bajos.',
                                'unique' => 'El nombre de usuario ya está registrado.',
                            ]),
                        Select::make('role')
                            ->label('Rol')
                            ->options(Rol::opciones())
                            ->required()
                            ->native(false)
                            ->disabled(fn (?User $record): bool => ($record?->is(auth()->user()) ?? false)
                                || ($record?->docente()->exists() ?? false))
                            ->helperText(fn (?User $record): ?string => ($record?->docente()->exists() ?? false)
                                ? 'El rol de una cuenta con perfil docente no se puede cambiar.'
                                : null),
                        Toggle::make('is_active')
                            ->label('Cuenta activa')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),
                    ])
                    ->columns(2),
            ]);
    }
}
