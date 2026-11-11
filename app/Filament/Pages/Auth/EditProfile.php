<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class EditProfile extends BaseEditProfile
{
    protected static bool $isDiscovered = false;

    public function getHeading(): string
    {
        return 'Mi perfil';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la cuenta')
                    ->schema([
                        TextInput::make('dni')
                            ->label('DNI')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('username')
                            ->label('Nombre de usuario')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('apellido_paterno')
                            ->label('Apellido paterno')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('apellido_materno')
                            ->label('Apellido materno')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('nombres')
                            ->label('Nombres')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('role')
                            ->label('Rol')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (): ?string => $this->getUser()->getRoleNames()->first()),
                    ])
                    ->columns(2),
                Section::make('Cambiar contraseña')
                    ->description('La nueva contraseña debe tener al menos 12 caracteres.')
                    ->schema([
                        $this->getCurrentPasswordFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $datos = $this->form->getState();

        /** @var User $usuario */
        $usuario = $this->getUser();

        app(UsuarioService::class)->cambiarPassword(
            $usuario,
            $datos['password'],
            $datos['currentPassword'],
            $usuario,
        );

        $this->renovarSesionActual($usuario);

        $this->data['currentPassword'] = null;
        $this->data['password'] = null;
        $this->data['passwordConfirmation'] = null;

        Notification::make()
            ->success()
            ->title('Contraseña actualizada')
            ->body('Las demás sesiones de su cuenta fueron cerradas.')
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['password'], $data['remember_token']);

        $data['role'] = $this->getUser()->getRoleNames()->first();

        return $data;
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Nueva contraseña')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->rule(Password::min(12))
            ->required()
            ->autocomplete('new-password')
            ->same('passwordConfirmation');
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('currentPassword')
            ->label('Contraseña actual')
            ->password()
            ->autocomplete('current-password')
            ->currentPassword(guard: 'web')
            ->revealable(filament()->arePasswordsRevealable())
            ->required();
    }

    private function renovarSesionActual(User $usuario): void
    {
        session([
            'auth_session_version' => $usuario->session_version,
            'password_hash_web' => $usuario->getAuthPassword(),
        ]);
    }
}
