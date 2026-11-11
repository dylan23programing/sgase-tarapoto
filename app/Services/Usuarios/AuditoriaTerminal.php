<?php

namespace App\Services\Usuarios;

use Illuminate\Support\Facades\Log;

class AuditoriaTerminal
{
    /**
     * @param  array<string, mixed>  $contexto
     */
    public function registrar(string $accion, array $contexto = []): void
    {
        Log::info('usuarios.terminal', [
            'accion' => $accion,
            'usuario_so' => $this->usuarioDelSistemaOperativo(),
            ...$contexto,
        ]);
    }

    public function usuarioDelSistemaOperativo(): string
    {
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $informacion = posix_getpwuid(posix_geteuid());

            if (is_array($informacion) && isset($informacion['name'])) {
                return $informacion['name'];
            }
        }

        return get_current_user() ?: 'desconocido';
    }
}
