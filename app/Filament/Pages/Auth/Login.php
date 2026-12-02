<?php

namespace App\Filament\Pages\Auth;

use App\Services\Auth\LoginThrottle;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    protected static bool $isDiscovered = false;

    protected Width|string|null $maxContentWidth = Width::Medium;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getUsernameFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ]);
    }

    public function getTitle(): string
    {
        return 'Iniciar sesión';
    }

    public function getHeading(): string
    {
        return 'Iniciar sesión';
    }

    public function getSubheading(): string
    {
        return 'Sistema de Gestión Académica y Seguimiento Estudiantil — EESPP Tarapoto';
    }

    public function authenticate(): ?LoginResponse
    {
        $datos = $this->form->getState();
        $credenciales = $this->getCredentialsFromFormData($datos);
        $throttle = app(LoginThrottle::class);

        if ($throttle->estaBloqueado($credenciales['username'])) {
            throw ValidationException::withMessages([
                'data.username' => 'Demasiados intentos fallidos. Intente nuevamente en '
                    .$throttle->segundosRestantes($credenciales['username']).' segundos.',
            ]);
        }

        $guard = Filament::auth();
        $proveedor = $guard->getProvider();
        $usuario = $proveedor->retrieveByCredentials($credenciales);

        if (
            ! $usuario
            || ! $proveedor->validateCredentials($usuario, $credenciales)
            || ! $usuario->is_active
        ) {
            $throttle->registrarFallo($credenciales['username']);

            throw ValidationException::withMessages([
                'data.username' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        $throttle->limpiar($credenciales['username']);

        $guard->login($usuario, (bool) ($datos['remember'] ?? false));

        session()->regenerate();
        session([
            'auth_session_version' => $usuario->session_version,
            'password_hash_web' => $usuario->getAuthPassword(),
        ]);

        return app(LoginResponse::class);
    }

    protected function getUsernameFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Nombre de usuario')
            ->required()
            ->maxLength(30)
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Contraseña')
            ->password()
            ->revealable()
            ->required()
            ->autocomplete('current-password')
            ->helperText('Para restablecer tu contraseña, comunícate con el Administrador del Sistema.');
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('remember')
            ->label('Recordarme');
    }

    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')
            ->label(new HtmlString('<span wire:loading.remove>Iniciar sesión</span><span wire:loading>Ingresando…</span>'))
            ->submit('authenticate')
            ->extraAttributes(['wire:loading.attr' => 'disabled'], merge: true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'username' => Str::lower(trim((string) $data['username'])),
            'password' => $data['password'],
        ];
    }
}
