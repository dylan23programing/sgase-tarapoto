<?php

use App\Filament\Pages\Auth\Login;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\Auth\LoginThrottle;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite el ingreso con nombre de usuario y contraseña', function (): void {
    $usuario = User::factory()->docente()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Secreta123456',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($usuario);
});

it('normaliza el nombre de usuario a minúsculas al ingresar', function (): void {
    $usuario = User::factory()->docente()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'JPerez',
            'password' => 'Secreta123456',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($usuario);
});

it('rechaza credenciales incorrectas con un mensaje genérico', function (): void {
    User::factory()->docente()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Incorrecta12345',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['username'])
        ->assertSee('Las credenciales no coinciden con nuestros registros.');

    $this->assertGuest();
});

it('rechaza el ingreso de una cuenta inactiva', function (): void {
    User::factory()->docente()->inactivo()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Secreta123456',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['username']);

    $this->assertGuest();
});

it('bloquea el ingreso durante sesenta segundos después de cinco fallos', function (): void {
    User::factory()->docente()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    foreach (range(1, LoginThrottle::MAX_INTENTOS) as $intento) {
        Livewire::test(Login::class)
            ->fillForm([
                'username' => 'jperez',
                'password' => 'Incorrecta12345',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);
    }

    $throttle = app(LoginThrottle::class);

    expect($throttle->estaBloqueado('jperez'))->toBeTrue()
        ->and($throttle->segundosRestantes('jperez'))->toBeGreaterThan(0)
        ->and(LoginAttempt::query()->find('jperez')->attempts)->toBe(5);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Secreta123456',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['username'])
        ->assertSee('Demasiados intentos fallidos');

    $this->assertGuest();

    $this->travel(61)->seconds();

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Secreta123456',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticated();
    expect(LoginAttempt::query()->count())->toBe(0);
});

it('comparte el contador de intentos entre variantes de mayúsculas y minúsculas', function (): void {
    User::factory()->docente()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    foreach (['jperez', 'jperez', 'jperez', 'JPEREZ', 'JPerez'] as $username) {
        Livewire::test(Login::class)
            ->fillForm([
                'username' => $username,
                'password' => 'Incorrecta12345',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['username']);
    }

    expect(app(LoginThrottle::class)->estaBloqueado('JPERez'))->toBeTrue()
        ->and(LoginAttempt::query()->count())->toBe(1);
});

it('reinicia el contador después de un ingreso correcto', function (): void {
    User::factory()->docente()->create([
        'username' => 'jperez',
        'password' => 'Secreta123456',
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Incorrecta12345',
        ])
        ->call('authenticate');

    Livewire::test(Login::class)
        ->fillForm([
            'username' => 'jperez',
            'password' => 'Secreta123456',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(LoginAttempt::query()->count())->toBe(0);
});
