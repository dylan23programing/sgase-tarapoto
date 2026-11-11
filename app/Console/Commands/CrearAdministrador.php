<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Services\Usuarios\AuditoriaTerminal;
use App\Services\Usuarios\UsuarioService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('usuarios:crear-administrador {--username=} {--dni=} {--apellido-paterno=} {--apellido-materno=} {--nombres=}')]
#[Description('Crea la cuenta inicial de un Administrador del Sistema')]
class CrearAdministrador extends Command
{
    public function handle(UsuarioService $usuarios, AuditoriaTerminal $auditoria): int
    {
        $datos = [
            'username' => $this->option('username') ?: $this->ask('Nombre de usuario'),
            'dni' => $this->option('dni') ?: $this->ask('DNI de ocho dígitos'),
            'apellido_paterno' => $this->option('apellido-paterno') ?: $this->ask('Apellido paterno'),
            'apellido_materno' => $this->option('apellido-materno') ?: $this->ask('Apellido materno'),
            'nombres' => $this->option('nombres') ?: $this->ask('Nombres'),
            'role' => Rol::AdministradorDelSistema->value,
        ];

        try {
            $resultado = $usuarios->crear($datos);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        }

        $usuario = $resultado['usuario'];

        $auditoria->registrar('crear_administrador', [
            'username' => $usuario->username,
            'dni' => $usuario->dni,
            'created_by_id' => null,
            'updated_by_id' => null,
        ]);

        $this->info("Administrador creado: {$usuario->username}");
        $this->warn("Contraseña temporal: {$resultado['password_temporal']}");
        $this->line('Esta contraseña se muestra una sola vez. El usuario deberá cambiarla al ingresar.');

        return self::SUCCESS;
    }
}
