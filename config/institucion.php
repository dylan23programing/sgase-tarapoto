<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Autoridad institucional
    |--------------------------------------------------------------------------
    |
    | Nombre de la autoridad que se precarga en el acta consolidada. Si la
    | variable no está definida, el campo inicia vacío y Secretaría Académica
    | puede completarlo antes de exportar.
    |
    */

    'autoridad_nombre' => env('INSTITUCION_AUTORIDAD_NOMBRE', ''),
];
