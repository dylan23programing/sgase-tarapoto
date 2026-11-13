<?php

namespace App\Services\Usuarios;

use App\Enums\Rol;
use App\Models\User;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UsuarioService
{
    public const LONGITUD_MINIMA_PASSWORD = 12;

    public const LONGITUD_PASSWORD_TEMPORAL = 16;

    /**
     * @param  array<string, mixed>  $datos
     * @return array{usuario: User, password_temporal: string}
     */
    public function crear(array $datos, ?User $autor = null): array
    {
        $datos = $this->normalizarDatos($datos);
        $this->validar($datos, null, creando: true);

        $passwordTemporal = $this->generarPasswordTemporal();

        $usuario = DB::transaction(function () use ($datos, $autor, $passwordTemporal): User {
            $usuario = User::create([
                ...Arr::except($datos, ['role']),
                'password' => $passwordTemporal,
                'is_active' => true,
                'must_change_password' => true,
                'session_version' => 1,
                'created_by_id' => $autor?->getKey(),
                'updated_by_id' => $autor?->getKey(),
            ]);

            $usuario->syncRoles([Role::findOrCreate($datos['role'], 'web')]);

            return $usuario;
        });

        return [
            'usuario' => $usuario,
            'password_temporal' => $passwordTemporal,
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(User $usuario, array $datos, ?User $autor = null): User
    {
        $datos = $this->normalizarDatos($datos);
        $this->validar($datos, $usuario);

        return DB::transaction(function () use ($usuario, $datos, $autor): User {
            $rolActual = $usuario->getRoleNames()->first();
            $rolNuevo = $datos['role'] ?? $rolActual;
            $activoNuevo = array_key_exists('is_active', $datos)
                ? (bool) $datos['is_active']
                : $usuario->is_active;

            if ($autor?->is($usuario)) {
                if (array_key_exists('is_active', $datos) && ! $activoNuevo) {
                    throw ValidationException::withMessages([
                        'is_active' => 'No puede desactivar su propia cuenta.',
                    ]);
                }

                if (array_key_exists('role', $datos) && $datos['role'] !== $rolActual) {
                    throw ValidationException::withMessages([
                        'role' => 'No puede cambiar su propio rol.',
                    ]);
                }
            }

            $this->protegerUltimoAdministrador($usuario, $rolNuevo, $activoNuevo);

            if (
                array_key_exists('role', $datos)
                && $datos['role'] !== $rolActual
                && $usuario->docente()->exists()
            ) {
                throw ValidationException::withMessages([
                    'role' => 'No puede cambiar el rol de una cuenta que tiene un perfil docente.',
                ]);
            }

            $usuario->fill(Arr::except($datos, ['role']));
            $usuario->updated_by_id = $autor?->getKey();

            $seDesactiva = $usuario->isDirty('is_active') && $usuario->is_active === false;

            if ($seDesactiva) {
                $usuario->session_version++;
            }

            $usuario->save();

            if (array_key_exists('role', $datos)) {
                $usuario->syncRoles([Role::findOrCreate($datos['role'], 'web')]);
            }

            return $usuario->refresh();
        });
    }

    public function restablecerPassword(User $usuario, ?User $autor = null): string
    {
        $passwordTemporal = $this->generarPasswordTemporal();

        DB::transaction(function () use ($usuario, $autor, $passwordTemporal): void {
            $usuario->forceFill([
                'password' => $passwordTemporal,
                'must_change_password' => true,
                'session_version' => $usuario->session_version + 1,
                'updated_by_id' => $autor?->getKey(),
            ])->save();
        });

        return $passwordTemporal;
    }

    public function cambiarPassword(
        User $usuario,
        string $passwordNueva,
        ?string $passwordActual = null,
        ?User $autor = null,
    ): void {
        if ($passwordActual !== null && ! Hash::check($passwordActual, $usuario->password)) {
            throw ValidationException::withMessages([
                'currentPassword' => 'La contraseña actual no es correcta.',
            ]);
        }

        $this->validarPassword($passwordNueva);

        DB::transaction(function () use ($usuario, $passwordNueva, $autor): void {
            $usuario->forceFill([
                'password' => $passwordNueva,
                'must_change_password' => false,
                'session_version' => $usuario->session_version + 1,
                'updated_by_id' => $autor?->getKey(),
            ])->save();
        });
    }

    public function generarPasswordTemporal(): string
    {
        return Str::password(self::LONGITUD_PASSWORD_TEMPORAL);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function normalizarDatos(array $datos): array
    {
        $datos = Arr::only($datos, [
            'dni',
            'apellido_paterno',
            'apellido_materno',
            'nombres',
            'username',
            'is_active',
            'role',
        ]);

        if (array_key_exists('username', $datos)) {
            $datos['username'] = Str::lower(trim((string) $datos['username']));
        }

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function validar(array $datos, ?User $ignorar = null, bool $creando = false): void
    {
        $reglas = [
            'dni' => [
                'required',
                'string',
                'digits:8',
                Rule::unique('users', 'dni')->ignore($ignorar?->getKey()),
            ],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['required', 'string', 'max:100'],
            'nombres' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'min:4',
                'max:30',
                'regex:/^[a-z0-9._]+$/i',
                function (string $attribute, mixed $value, Closure $fail) use ($ignorar): void {
                    $existe = User::query()
                        ->whereRaw('lower(username) = ?', [Str::lower(trim((string) $value))])
                        ->when($ignorar, fn ($query) => $query->whereKeyNot($ignorar->getKey()))
                        ->exists();

                    if ($existe) {
                        $fail('El nombre de usuario ya está registrado.');
                    }
                },
            ],
            'role' => ['required', Rule::in(Rol::valores())],
            'is_active' => ['boolean'],
        ];

        if (! $creando) {
            $reglas = array_intersect_key($reglas, $datos);
        }

        Validator::make($datos, $reglas, [
            'dni.required' => 'El DNI es obligatorio.',
            'dni.string' => 'El DNI debe ser texto.',
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
            'dni.unique' => 'El DNI ya está registrado.',
            'apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'apellido_materno.required' => 'El apellido materno es obligatorio.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'username.required' => 'El nombre de usuario es obligatorio.',
            'username.min' => 'El nombre de usuario debe tener al menos 4 caracteres.',
            'username.max' => 'El nombre de usuario no debe superar los 30 caracteres.',
            'username.regex' => 'El nombre de usuario solo admite letras de la a a la z, números, puntos y guiones bajos.',
            'role.required' => 'El rol es obligatorio.',
            'role.in' => 'El rol seleccionado no es válido.',
        ])->validate();
    }

    private function validarPassword(string $password): void
    {
        if (mb_strlen($password) < self::LONGITUD_MINIMA_PASSWORD) {
            throw ValidationException::withMessages([
                'password' => 'La contraseña debe tener al menos 12 caracteres.',
            ]);
        }
    }

    private function protegerUltimoAdministrador(User $usuario, ?string $rolNuevo, bool $activoNuevo): void
    {
        $eraAdministrador = $usuario->esAdministrador();
        $sigueSiendoAdministradorActivo = $activoNuevo
            && $rolNuevo === Rol::AdministradorDelSistema->value;

        if (! $eraAdministrador || $sigueSiendoAdministradorActivo) {
            return;
        }

        Role::query()
            ->where('name', Rol::AdministradorDelSistema->value)
            ->where('guard_name', 'web')
            ->lockForUpdate()
            ->first();

        $otrosAdministradoresActivos = User::query()
            ->where('is_active', true)
            ->whereKeyNot($usuario->getKey())
            ->whereHas('roles', fn ($query) => $query
                ->where('name', Rol::AdministradorDelSistema->value)
                ->where('guard_name', 'web'))
            ->lockForUpdate()
            ->get();

        if ($otrosAdministradoresActivos->isEmpty()) {
            throw ValidationException::withMessages([
                'role' => 'Debe existir al menos un Administrador del Sistema activo.',
            ]);
        }
    }
}
