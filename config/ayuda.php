<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Artículos de ayuda
    |--------------------------------------------------------------------------
    |
    | Carpeta con los archivos Markdown curados para el asistente. Solo se
    | aceptan artículos con los roles secretario y docente.
    |
    */

    'ruta_articulos' => resource_path('ayuda'),

    /*
    |--------------------------------------------------------------------------
    | Recuperación local
    |--------------------------------------------------------------------------
    |
    | El asistente usa TF-IDF y similitud coseno en PHP, sin costo ni
    | servicios externos. Los fragmentos con puntuación menor al mínimo se
    | descartan para evitar responder con contenido poco relacionado.
    |
    */

    'recuperacion' => [
        'limite_fragmentos' => 4,
        'similitud_minima' => 0.10,
    ],

    'max_caracteres_pregunta' => 500,

    'limite_consultas' => [
        'por_hora' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Generación con IA (opcional y gratuita)
    |--------------------------------------------------------------------------
    |
    | El nivel gratuito de Gemini se usa cuando la funcionalidad está activa y
    | existe una clave configurada. Si no hay clave o el proveedor falla, el
    | asistente responde con los procedimientos recuperados en modo local.
    |
    */

    'ia' => [
        'habilitada' => (bool) env('AYUDA_IA_HABILITADA', false),
        'proveedor' => env('AYUDA_IA_PROVEEDOR', 'gemini'),
        'modelo' => env('AYUDA_IA_MODELO'),
        'tiempo_espera' => (int) env('AYUDA_IA_TIEMPO_ESPERA', 25),
    ],
];
