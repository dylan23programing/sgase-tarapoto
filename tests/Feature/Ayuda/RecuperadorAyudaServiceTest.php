<?php

use App\Services\Ayuda\ContenidoAyudaService;
use App\Services\Ayuda\RecuperadorAyudaService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('recupera el artículo relacionado con la pregunta', function (): void {
    $fragmentos = app(ContenidoAyudaService::class)->fragmentos('secretario');
    $resultados = app(RecuperadorAyudaService::class)->recuperar('¿Cómo cierro un curso?', $fragmentos);

    expect($resultados)->not->toBeEmpty()
        ->and($resultados[0]['articulo'])->toBe('secretario-revision-cierre.md')
        ->and($resultados[0]['puntuacion'])->toBeGreaterThan(0);
});

it('normaliza acentos y mayúsculas en la consulta', function (): void {
    $fragmentos = app(ContenidoAyudaService::class)->fragmentos('docente');
    $resultados = app(RecuperadorAyudaService::class)->recuperar('COMO CAMBIO MI CONTRASENA', $fragmentos);

    expect($resultados)->not->toBeEmpty()
        ->and($resultados[0]['articulo'])->toBe('comun-perfil-contrasena.md');
});

it('devuelve vacío cuando no hay coincidencias suficientes', function (): void {
    $fragmentos = app(ContenidoAyudaService::class)->fragmentos('docente');
    $resultados = app(RecuperadorAyudaService::class)->recuperar('receta de cocina con pollo', $fragmentos);

    expect($resultados)->toBe([]);
});

it('respeta el límite de fragmentos recuperados', function (): void {
    $fragmentos = app(ContenidoAyudaService::class)->fragmentos('docente');
    $resultados = app(RecuperadorAyudaService::class)->recuperar('curso calificaciones docente', $fragmentos, 1, 0.01);

    expect($resultados)->toHaveCount(1);
});
