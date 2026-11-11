<?php

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\CambiarPassword;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('redirige al cambio obligatorio cuando el usuario debe cambiar su contraseña', function (): void {
    $usuario = User::factory()->docente()->debeCambiarPassword()->create([
        'password' => 'Temporal123456',
    ]);

    $this->actingAs($usuario)
        ->withSession(['auth_session_version' => $usuario->session_version])
        ->get('/admin')
        ->assertRedirect('/admin/cambiar-password');

    $this->get('/admin/cambiar-password')->assertOk();
});

it('permite completar el cambio obligatorio de contraseña', function (): void {
    $usuario = User::factory()->docente()->debeCambiarPassword()->create([
        'password' => 'Temporal123456',
    ]);

    $this->actingAs($usuario)
        ->withSession(['auth_session_version' => $usuario->session_version]);

    Livewire::test(CambiarPassword::class)
        ->fillForm([
            'currentPassword' => 'Temporal123456',
            'password' => 'NuevaClave12345',
            'passwordConfirmation' => 'NuevaClave12345',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    $usuario->refresh();

    expect(Hash::check('NuevaClave12345', $usuario->password))->toBeTrue()
        ->and($usuario->must_change_password)->toBeFalse()
        ->and($usuario->session_version)->toBe(2)
        ->and(session('auth_session_version'))->toBe(2);
});

it('rechaza el cambio obligatorio con la contraseña actual incorrecta', function (): void {
    $usuario = User::factory()->docente()->debeCambiarPassword()->create([
        'password' => 'Temporal123456',
    ]);

    $this->actingAs($usuario)
        ->withSession(['auth_session_version' => $usuario->session_version]);

    Livewire::test(CambiarPassword::class)
        ->fillForm([
            'currentPassword' => 'Incorrecta12345',
            'password' => 'NuevaClave12345',
            'passwordConfirmation' => 'NuevaClave12345',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect(Hash::check('Temporal123456', $usuario->refresh()->password))->toBeTrue();
});

it('exige al menos doce caracteres en la nueva contraseña', function (): void {
    $usuario = User::factory()->docente()->debeCambiarPassword()->create([
        'password' => 'Temporal123456',
    ]);

    $this->actingAs($usuario)
        ->withSession(['auth_session_version' => $usuario->session_version]);

    Livewire::test(CambiarPassword::class)
        ->fillForm([
            'currentPassword' => 'Temporal123456',
            'password' => 'Corta123',
            'passwordConfirmation' => 'Corta123',
        ])
        ->call('save')
        ->assertHasFormErrors(['password']);
});

it('cambia la contraseña desde el perfil y conserva solo la sesión actual', function (): void {
    $usuario = User::factory()->docente()->create([
        'password' => 'Actual123456',
    ]);

    $this->actingAs($usuario)
        ->withSession([
            'auth_session_version' => $usuario->session_version,
            'password_hash_web' => $usuario->getAuthPassword(),
        ]);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'currentPassword' => 'Actual123456',
            'password' => 'NuevaClave12345',
            'passwordConfirmation' => 'NuevaClave12345',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $usuario->refresh();

    expect(Hash::check('NuevaClave12345', $usuario->password))->toBeTrue()
        ->and($usuario->session_version)->toBe(2)
        ->and(session('auth_session_version'))->toBe(2);

    $this->withSession(['auth_session_version' => 1])
        ->get('/admin')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('rechaza el cambio voluntario si la contraseña actual no coincide', function (): void {
    $usuario = User::factory()->docente()->create([
        'password' => 'Actual123456',
    ]);

    $this->actingAs($usuario)
        ->withSession([
            'auth_session_version' => $usuario->session_version,
            'password_hash_web' => $usuario->getAuthPassword(),
        ]);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'currentPassword' => 'Incorrecta12345',
            'password' => 'NuevaClave12345',
            'passwordConfirmation' => 'NuevaClave12345',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect(Hash::check('Actual123456', $usuario->refresh()->password))->toBeTrue();
});

it('invalida las sesiones anteriores después de un restablecimiento administrativo', function (): void {
    $administrador = User::factory()->administrador()->create();
    $usuario = User::factory()->docente()->create([
        'password' => 'Actual123456',
    ]);

    $this->actingAs($usuario)
        ->withSession([
            'auth_session_version' => $usuario->session_version,
            'password_hash_web' => $usuario->getAuthPassword(),
        ]);

    $temporal = app(UsuarioService::class)->restablecerPassword($usuario, $administrador);

    expect($usuario->refresh()->must_change_password)->toBeTrue()
        ->and($usuario->session_version)->toBe(2)
        ->and(mb_strlen($temporal))->toBeGreaterThanOrEqual(12)
        ->and(Hash::check($temporal, $usuario->password))->toBeTrue();

    $this->get('/admin')->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('invalida la sesión de una cuenta desactivada', function (): void {
    $administrador = User::factory()->administrador()->create();
    $otroAdministrador = User::factory()->administrador()->create();
    $usuario = User::factory()->docente()->create();

    app(UsuarioService::class)->actualizar($usuario, ['is_active' => false], $otroAdministrador);

    expect($usuario->refresh()->is_active)->toBeFalse()
        ->and($usuario->session_version)->toBe(2);

    $this->actingAs($usuario)
        ->withSession(['auth_session_version' => 1])
        ->get('/admin')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('cierra la sesión al salir del panel', function (): void {
    $usuario = User::factory()->docente()->create();

    $this->actingAs($usuario)
        ->withSession(['auth_session_version' => $usuario->session_version])
        ->post('/admin/logout')
        ->assertRedirect();

    $this->assertGuest();
});

it('configura las sesiones para vencer tras sesenta minutos de inactividad', function (): void {
    expect(config('session.lifetime'))->toBe(60);
});
