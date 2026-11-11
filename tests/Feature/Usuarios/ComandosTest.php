<?php

use App\Enums\Rol;
use App\Models\User;
use App\Services\Usuarios\AuditoriaTerminal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

it('crea el administrador inicial desde la terminal con autoría nula', function (): void {
    Log::spy();

    $codigo = Artisan::call('usuarios:crear-administrador', [
        '--username' => 'admin.inicial',
        '--dni' => '12345678',
        '--apellido-paterno' => 'Pérez',
        '--apellido-materno' => 'Gómez',
        '--nombres' => 'Ana',
    ]);

    expect($codigo)->toBe(0);

    $administrador = User::query()->where('username', 'admin.inicial')->firstOrFail();

    expect($administrador->dni)->toBe('12345678')
        ->and($administrador->is_active)->toBeTrue()
        ->and($administrador->must_change_password)->toBeTrue()
        ->and($administrador->created_by_id)->toBeNull()
        ->and($administrador->updated_by_id)->toBeNull()
        ->and($administrador->getRoleNames()->all())->toBe([Rol::AdministradorDelSistema->value]);

    $salida = Artisan::output();
    $usuarioSo = app(AuditoriaTerminal::class)->usuarioDelSistemaOperativo();

    expect($salida)->toContain('Contraseña temporal:')
        ->and($salida)->toContain('Administrador creado: admin.inicial');

    Log::shouldHaveReceived('info')
        ->withArgs(function (string $mensaje, array $contexto) use ($usuarioSo): bool {
            return $mensaje === 'usuarios.terminal'
                && ($contexto['accion'] ?? null) === 'crear_administrador'
                && ($contexto['usuario_so'] ?? null) === $usuarioSo
                && array_key_exists('created_by_id', $contexto)
                && $contexto['created_by_id'] === null
                && array_key_exists('updated_by_id', $contexto)
                && $contexto['updated_by_id'] === null;
        })
        ->once();
});

it('muestra una contraseña temporal de al menos doce caracteres al crear el administrador', function (): void {
    $codigo = Artisan::call('usuarios:crear-administrador', [
        '--username' => 'admin.temporal',
        '--dni' => '23456789',
        '--apellido-paterno' => 'Pérez',
        '--apellido-materno' => 'Gómez',
        '--nombres' => 'Ana',
    ]);

    expect($codigo)->toBe(0);

    $salida = Artisan::output();
    $administrador = User::query()->where('username', 'admin.temporal')->firstOrFail();

    preg_match('/Contraseña temporal: (\S+)/', $salida, $coincidencias);

    expect($coincidencias)->toHaveCount(2)
        ->and(mb_strlen($coincidencias[1]))->toBeGreaterThanOrEqual(12)
        ->and(Hash::check($coincidencias[1], $administrador->password))->toBeTrue();
});

it('falla al crear un administrador con datos inválidos', function (): void {
    User::factory()->docente()->create(['username' => 'jperez']);

    $this->artisan('usuarios:crear-administrador', [
        '--username' => 'JPERez',
        '--dni' => '1234',
        '--apellido-paterno' => 'Pérez',
        '--apellido-materno' => 'Gómez',
        '--nombres' => 'Ana',
    ])->assertFailed();

    expect(User::query()->where('username', 'jperez')->count())->toBe(1);
});

it('recupera el acceso administrativo desde la terminal con autoría nula', function (): void {
    Log::spy();

    $usuario = User::factory()->docente()->inactivo()->create([
        'username' => 'jperez',
        'password' => 'Actual123456',
        'session_version' => 3,
    ]);

    $codigo = Artisan::call('usuarios:recuperar-acceso', ['username' => 'JPerez']);

    expect($codigo)->toBe(0);

    $usuario->refresh();

    expect($usuario->is_active)->toBeTrue()
        ->and($usuario->must_change_password)->toBeTrue()
        ->and($usuario->session_version)->toBe(4)
        ->and($usuario->updated_by_id)->toBeNull()
        ->and($usuario->getRoleNames()->all())->toBe([Rol::AdministradorDelSistema->value]);

    $salida = Artisan::output();
    $usuarioSo = app(AuditoriaTerminal::class)->usuarioDelSistemaOperativo();

    expect($salida)->toContain('Acceso administrativo restablecido: jperez')
        ->and($salida)->toContain('Contraseña temporal:');

    Log::shouldHaveReceived('info')
        ->withArgs(function (string $mensaje, array $contexto) use ($usuarioSo): bool {
            return $mensaje === 'usuarios.terminal'
                && ($contexto['accion'] ?? null) === 'recuperar_acceso_administrativo'
                && ($contexto['usuario_so'] ?? null) === $usuarioSo
                && ($contexto['username'] ?? null) === 'jperez'
                && array_key_exists('created_by_id', $contexto)
                && $contexto['created_by_id'] === null
                && array_key_exists('updated_by_id', $contexto)
                && $contexto['updated_by_id'] === null;
        })
        ->once();
});

it('falla al recuperar una cuenta inexistente', function (): void {
    $this->artisan('usuarios:recuperar-acceso', ['username' => 'inexistente'])
        ->assertFailed();
});

it('mantiene activo al administrador al recuperar su propio acceso', function (): void {
    $administrador = User::factory()->administrador()->create([
        'username' => 'admin.unico',
    ]);

    $this->artisan('usuarios:recuperar-acceso', ['username' => 'admin.unico'])
        ->assertSuccessful();

    expect($administrador->refresh()->is_active)->toBeTrue()
        ->and($administrador->hasRole(Rol::AdministradorDelSistema->value))->toBeTrue();
});
