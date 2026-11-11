<?php

use App\Enums\Rol;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Services\Usuarios\UsuarioService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('permite al administrador ver el listado y bloquea a los demás roles', function (): void {
    $administrador = User::factory()->administrador()->create();
    $docente = User::factory()->docente()->create();

    $this->actingAs($administrador)
        ->get('/admin/users')
        ->assertOk();

    $this->actingAs($docente)
        ->get('/admin/users')
        ->assertForbidden();
});

it('bloquea el acceso directo a las páginas de administración para otros roles', function (): void {
    $administrador = User::factory()->administrador()->create();
    $docente = User::factory()->docente()->create();

    $this->actingAs($docente)
        ->get('/admin/users/create')
        ->assertForbidden();

    $this->actingAs($docente)
        ->get("/admin/users/{$administrador->id}/edit")
        ->assertForbidden();
});

it('crea una cuenta con contraseña temporal, rol único y autoría', function (): void {
    $administrador = User::factory()->administrador()->create();

    $this->actingAs($administrador);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'dni' => '01234567',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => 'Gómez',
            'nombres' => 'Juan',
            'username' => 'JUAN.PEREZ',
            'role' => Rol::Docente->value,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect('/admin/users');

    $creado = User::query()->where('username', 'juan.perez')->firstOrFail();

    expect($creado->dni)->toBe('01234567')
        ->and($creado->is_active)->toBeTrue()
        ->and($creado->must_change_password)->toBeTrue()
        ->and($creado->created_by_id)->toBe($administrador->id)
        ->and($creado->updated_by_id)->toBe($administrador->id)
        ->and($creado->getRoleNames()->all())->toBe([Rol::Docente->value])
        ->and(Hash::needsRehash($creado->password))->toBeFalse();
});

it('rechaza un username que solo difiere en mayúsculas', function (): void {
    $administrador = User::factory()->administrador()->create();
    User::factory()->docente()->create(['username' => 'juan.perez']);

    $this->actingAs($administrador);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'dni' => '87654321',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => 'Gómez',
            'nombres' => 'Juan',
            'username' => 'Juan.Perez',
            'role' => Rol::Docente->value,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['username']);

    expect(User::query()->where('dni', '87654321')->exists())->toBeFalse();
});

it('rechaza un DNI repetido', function (): void {
    $administrador = User::factory()->administrador()->create();
    User::factory()->docente()->create(['dni' => '12345678']);

    $this->actingAs($administrador);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'dni' => '12345678',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => 'Gómez',
            'nombres' => 'Juan',
            'username' => 'otro.usuario',
            'role' => Rol::Docente->value,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['dni']);
});

it('edita una cuenta y registra quién realizó el cambio', function (): void {
    $administrador = User::factory()->administrador()->create();
    $usuario = User::factory()->docente()->create([
        'nombres' => 'Nombre original',
    ]);

    $this->actingAs($administrador);

    Livewire::test(EditUser::class, ['record' => $usuario->getKey()])
        ->fillForm([
            'nombres' => 'Nombre actualizado',
            'role' => Rol::Docente->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $usuario->refresh();

    expect($usuario->nombres)->toBe('Nombre actualizado')
        ->and($usuario->updated_by_id)->toBe($administrador->id);
});

it('impide que un administrador desactive su propia cuenta o cambie su rol', function (): void {
    $administrador = User::factory()->administrador()->create();

    expect(fn () => app(UsuarioService::class)->actualizar(
        $administrador,
        ['is_active' => false],
        $administrador,
    ))->toThrow(ValidationException::class);

    expect(fn () => app(UsuarioService::class)->actualizar(
        $administrador,
        ['role' => Rol::Docente->value],
        $administrador,
    ))->toThrow(ValidationException::class);

    expect($administrador->refresh()->is_active)->toBeTrue()
        ->and($administrador->hasRole(Rol::AdministradorDelSistema->value))->toBeTrue();
});

it('conserva al menos un administrador activo', function (): void {
    $administrador = User::factory()->administrador()->create();

    expect(fn () => app(UsuarioService::class)->actualizar(
        $administrador,
        ['is_active' => false],
        null,
    ))->toThrow(ValidationException::class);

    expect($administrador->refresh()->is_active)->toBeTrue();

    $otroAdministrador = User::factory()->administrador()->create();

    app(UsuarioService::class)->actualizar($administrador, ['is_active' => false], $otroAdministrador);

    expect($administrador->refresh()->is_active)->toBeFalse()
        ->and($otroAdministrador->refresh()->is_active)->toBeTrue();
});

it('rechaza cambiar el rol del último administrador activo', function (): void {
    $administrador = User::factory()->administrador()->create();

    expect(fn () => app(UsuarioService::class)->actualizar(
        $administrador,
        ['role' => Rol::Docente->value],
        null,
    ))->toThrow(ValidationException::class);

    expect($administrador->refresh()->hasRole(Rol::AdministradorDelSistema->value))->toBeTrue();
});

it('restablece la contraseña con una temporal y registra al autor', function (): void {
    $administrador = User::factory()->administrador()->create();
    $usuario = User::factory()->docente()->create(['password' => 'Actual123456']);

    $temporal = app(UsuarioService::class)->restablecerPassword($usuario, $administrador);

    $usuario->refresh();

    expect(mb_strlen($temporal))->toBeGreaterThanOrEqual(12)
        ->and(Hash::check($temporal, $usuario->password))->toBeTrue()
        ->and($usuario->must_change_password)->toBeTrue()
        ->and($usuario->session_version)->toBe(2)
        ->and($usuario->updated_by_id)->toBe($administrador->id);
});

it('aplica la política de restablecimiento solo entre administradores', function (): void {
    $administrador = User::factory()->administrador()->create();
    $otroAdministrador = User::factory()->administrador()->create();
    $usuario = User::factory()->docente()->create();

    expect($administrador->can('resetPassword', $administrador))->toBeFalse()
        ->and($otroAdministrador->can('resetPassword', $administrador))->toBeTrue()
        ->and($administrador->can('resetPassword', $usuario))->toBeTrue()
        ->and($usuario->can('resetPassword', $administrador))->toBeFalse();
});

it('busca cuentas por apellidos y filtra por estado', function (): void {
    $administrador = User::factory()->administrador()->create();
    $juan = User::factory()->docente()->create([
        'dni' => '11111111',
        'apellido_paterno' => 'Pérez',
        'nombres' => 'Juan',
        'username' => 'jperez',
    ]);
    $maria = User::factory()->secretarioAcademico()->create([
        'dni' => '22222222',
        'apellido_paterno' => 'Gómez',
        'nombres' => 'María',
        'username' => 'mgomez',
    ]);
    $inactivo = User::factory()->docente()->inactivo()->create([
        'dni' => '33333333',
        'apellido_paterno' => 'Torres',
        'nombres' => 'Carlos',
        'username' => 'ctorres',
    ]);

    $this->actingAs($administrador);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$juan, $maria, $inactivo])
        ->searchTable('Pérez')
        ->assertCanSeeTableRecords([$juan])
        ->assertCanNotSeeTableRecords([$maria, $inactivo])
        ->searchTable('')
        ->filterTable('is_active', false)
        ->assertCanSeeTableRecords([$inactivo])
        ->assertCanNotSeeTableRecords([$juan, $maria]);
});
