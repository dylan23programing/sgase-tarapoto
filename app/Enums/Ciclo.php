<?php

namespace App\Enums;

enum Ciclo: int
{
    case I = 1;
    case II = 2;
    case III = 3;
    case IV = 4;
    case V = 5;
    case VI = 6;
    case VII = 7;
    case VIII = 8;
    case IX = 9;
    case X = 10;

    public function romano(): string
    {
        return $this->name;
    }

    /**
     * @return array<int, string>
     */
    public static function opciones(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $ciclo): array => [$ciclo->value => $ciclo->romano()])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
