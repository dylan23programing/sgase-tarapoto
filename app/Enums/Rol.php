<?php

namespace App\Enums;

enum Rol: string
{
    case AdministradorDelSistema = 'Administrador del Sistema';
    case SecretarioAcademico = 'Secretario Académico';
    case Docente = 'Docente';

    /**
     * @return array<int, string>
     */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        return array_combine(self::valores(), self::valores());
    }
}
