<?php

namespace App\Enums;

enum DenominacionSeccion: string
{
    case Unica = 'Única';
    case A = 'A';
    case B = 'B';

    public function esUnica(): bool
    {
        return $this === self::Unica;
    }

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
