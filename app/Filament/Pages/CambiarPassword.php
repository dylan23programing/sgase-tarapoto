<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class CambiarPassword extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public function mount(): void
    {
        if (! auth()->user()?->must_change_password) {
            $this->redirect(Filament::getUrl());

            return;
        }

        $this->form->fill();
    }

    public function getHeading(): string
    {
        return 'Cambio obligatorio de contraseña';
    }

    public function getSubheading(): ?string
    {
        return 'Debe cambiar la contraseña temporal antes de continuar.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('currentPassword')
                    ->label('Contraseña actual')
                    ->password()
                    ->autocomplete('current-password')
                    ->currentPassword(guard: 'web')
                    ->revealable(filament()->arePasswordsRevealable())
                    ->required(),
                TextInput::make('password')
                    ->label('Nueva contraseña')
                    ->password()
                    ->autocomplete('new-password')
                    ->revealable(filament()->arePasswordsRevealable())
                    ->rule(Password::min(12))
                    ->required()
                    ->same('passwordConfirmation'),
                TextInput::make('passwordConfirmation')
                    ->label('Confirmar nueva contraseña')
                    ->password()
                    ->autocomplete('new-password')
                    ->revealable(filament()->arePasswordsRevealable())
                    ->required(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Cambiar contraseña')
                                ->submit('save'),
                        ])->fullWidth(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $datos = $this->form->getState();

        /** @var User $usuario */
        $usuario = auth()->user();

        app(UsuarioService::class)->cambiarPassword(
            $usuario,
            $datos['password'],
            $datos['currentPassword'],
            $usuario,
        );

        session([
            'auth_session_version' => $usuario->session_version,
            'password_hash_web' => $usuario->getAuthPassword(),
        ]);

        Notification::make()
            ->success()
            ->title('Contraseña actualizada')
            ->body('Ya puede utilizar el sistema.')
            ->send();

        $this->redirect(Filament::getUrl());
    }
}
