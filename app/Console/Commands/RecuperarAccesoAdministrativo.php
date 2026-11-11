<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use App\Services\Usuarios\AuditoriaTerminal;
use App\Services\Usuarios\UsuarioService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Signature('usuarios:recuperar-acceso {username?}')]
#[Description('Restablece el acceso de una cuenta administrativa desde la terminal')]
class RecuperarAccesoAdministrativo extends Command
{
    public function handle(UsuarioService $usuarios, AuditoriaTerminal $auditoria): int
    {
        $username = Str::lower(trim((string) ($this->argument('username') ?: $this->ask('Nombre de usuario'))));

        $usuario = User::query()
            ->whereRaw('lower(username) = ?', [$username])
            ->first();

        if (! $usuario) {
            $this->error("No existe una cuenta con el nombre de usuario {$username}.");

            return self::FAILURE;
        }

        try {
            $usuarios->actualizar($usuario, [
                'role' => Rol::AdministradorDelSistema->value,
                'is_active' => true,
            ]);

            $passwordTemporal = $usuarios->restablecerPassword($usuario);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        }

        $auditoria->registrar('recuperar_acceso_administrativo', [
            'username' => $usuario->username,
            'created_by_id' => null,
            'updated_by_id' => null,
        ]);

        $this->info("Acceso administrativo restablecido: {$usuario->username}");
        $this->warn("Contraseña temporal: {$passwordTemporal}");
        $this->line('Esta contraseña se muestra una sola vez. El usuario deberá cambiarla al ingresar.');

        return self::SUCCESS;
    }
}
