<?php

use App\Services\Ayuda\ContenidoAyudaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

it('carga solo los fragmentos permitidos para cada rol', function (): void {
    $servicio = app(ContenidoAyudaService::class);

    $secretario = collect($servicio->fragmentos('secretario'));
    $docente = collect($servicio->fragmentos('docente'));

    expect($secretario)->not->toBeEmpty()
        ->and($docente)->not->toBeEmpty()
        ->and($secretario->every(fn (array $fragmento): bool => in_array('secretario', $fragmento['roles'], true)))->toBeTrue()
        ->and($docente->every(fn (array $fragmento): bool => in_array('docente', $fragmento['roles'], true)))->toBeTrue()
        ->and($secretario->contains('articulo', 'comun-perfil-contrasena.md'))->toBeTrue()
        ->and($docente->contains('articulo', 'comun-perfil-contrasena.md'))->toBeTrue()
        ->and($secretario->contains('articulo', 'docente-registrar-calificaciones.md'))->toBeFalse()
        ->and($docente->contains('articulo', 'secretario-revision-cierre.md'))->toBeFalse();
});

it('devuelve preguntas sugeridas según el rol', function (): void {
    $servicio = app(ContenidoAyudaService::class);

    $secretario = $servicio->preguntasSugeridas('secretario');
    $docente = $servicio->preguntasSugeridas('docente');

    expect($secretario)->toContain('¿Cómo creo una sección?')
        ->and($secretario)->toContain('¿Cómo cambio mi contraseña?')
        ->and($secretario)->not->toContain('¿Cómo configuro la evaluación de un curso?')
        ->and($docente)->toContain('¿Cómo configuro la evaluación de un curso?')
        ->and($docente)->toContain('¿Cómo cambio mi contraseña?')
        ->and($docente)->not->toContain('¿Cómo creo una sección?');
});

it('rechaza roles no permitidos', function (): void {
    $servicio = app(ContenidoAyudaService::class);

    expect(fn () => $servicio->fragmentos('administrador'))
        ->toThrow(InvalidArgumentException::class);
});

it('rechaza artículos con roles no permitidos en sus metadatos', function (): void {
    $ruta = storage_path('framework/testing/ayuda-rol-invalido-'.uniqid());
    File::ensureDirectoryExists($ruta);

    try {
        File::put($ruta.'/invalido.md', "---\ntitulo: Prueba\nroles: administrador\npreguntas: ¿Prueba?\n---\n\n## Sección\nContenido de prueba.\n");

        config(['ayuda.ruta_articulos' => $ruta]);

        expect(fn () => app(ContenidoAyudaService::class)->fragmentos('secretario'))
            ->toThrow(InvalidArgumentException::class);
    } finally {
        File::deleteDirectory($ruta);
    }
});

it('no contiene artículos con procedimientos exclusivos del administrador', function (): void {
    $servicio = app(ContenidoAyudaService::class);

    $fragmentos = collect($servicio->fragmentos('secretario'))
        ->merge($servicio->fragmentos('docente'));

    expect($fragmentos->pluck('roles')->flatten()->unique()->sort()->values()->all())
        ->toBe(['docente', 'secretario']);
});
