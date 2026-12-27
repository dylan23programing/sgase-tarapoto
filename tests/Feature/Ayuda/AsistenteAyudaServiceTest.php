<?php

use App\Ai\Agents\AsistenteAyuda;
use App\Models\User;
use App\Services\Ayuda\AsistenteAyudaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Prompts\AgentPrompt;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
});

it('responde en modo local usando los fragmentos del rol', function (): void {
    config(['ayuda.ia.habilitada' => false]);
    $docente = User::factory()->docente()->create();

    $resultado = app(AsistenteAyudaService::class)->consultar($docente, '¿Cómo registro las calificaciones de mi curso?');

    expect($resultado['estado'])->toBe(AsistenteAyudaService::ESTADO_LOCAL)
        ->and($resultado['respuesta'])->toContain('Registrar calificaciones')
        ->and($resultado['fuentes'])->not->toBeEmpty()
        ->and(collect($resultado['fuentes'])->every(fn (array $fuente): bool => ! str_starts_with($fuente['articulo'], 'secretario-')))->toBeTrue();
});

it('aísla el contenido de Secretaría y Docencia y comparte los artículos comunes', function (): void {
    config(['ayuda.ia.habilitada' => false]);
    $secretario = User::factory()->secretarioAcademico()->create();
    $docente = User::factory()->docente()->create();
    $servicio = app(AsistenteAyudaService::class);

    $consultaDocenteParaSecretario = $servicio->consultar($secretario, '¿Cómo configuro la evaluación de un curso?');
    $consultaSecretarioParaDocente = $servicio->consultar($docente, '¿Cómo creo una sección?');

    expect(collect($consultaDocenteParaSecretario['fuentes'])->every(fn (array $fuente): bool => ! str_starts_with($fuente['articulo'], 'docente-')))->toBeTrue()
        ->and(collect($consultaSecretarioParaDocente['fuentes'])->every(fn (array $fuente): bool => ! str_starts_with($fuente['articulo'], 'secretario-')))->toBeTrue();

    $comunSecretario = $servicio->consultar($secretario, '¿Cómo cambio mi contraseña?');
    $comunDocente = $servicio->consultar($docente, '¿Cómo cambio mi contraseña?');

    expect($comunSecretario['fuentes'][0]['articulo'] ?? null)->toBe('comun-perfil-contrasena.md')
        ->and($comunDocente['fuentes'][0]['articulo'] ?? null)->toBe('comun-perfil-contrasena.md');
});

it('usa el agente simulado cuando la IA está habilitada y devuelve las fuentes recuperadas', function (): void {
    config([
        'ayuda.ia.habilitada' => true,
        'ayuda.ia.proveedor' => 'gemini',
        'ai.providers.gemini.key' => 'clave-de-prueba',
    ]);
    AsistenteAyuda::fake(['Abra **Mis cursos** y use **Registrar calificaciones**.']);
    $docente = User::factory()->docente()->create();

    $resultado = app(AsistenteAyudaService::class)->consultar($docente, '¿Cómo registro las calificaciones?');

    expect($resultado['estado'])->toBe(AsistenteAyudaService::ESTADO_IA)
        ->and($resultado['respuesta'])->toContain('Mis cursos')
        ->and($resultado['fuentes'])->not->toBeEmpty()
        ->and($resultado['fuentes'][0]['articulo'])->toBe('docente-registrar-calificaciones.md');

    AsistenteAyuda::assertPrompted(function (AgentPrompt $prompt): bool {
        return str_contains($prompt->prompt, 'Rol del usuario: Docente')
            && str_contains($prompt->prompt, '¿Cómo registro las calificaciones?')
            && str_contains($prompt->prompt, 'Artículo: Registrar calificaciones')
            && ! str_contains($prompt->prompt, 'Revisión y cierre de cursos')
            && ! str_contains($prompt->prompt, 'Secretaría');
    });
});

it('no invoca al agente cuando no hay coincidencias', function (): void {
    config([
        'ayuda.ia.habilitada' => true,
        'ayuda.ia.proveedor' => 'gemini',
        'ai.providers.gemini.key' => 'clave-de-prueba',
    ]);
    AsistenteAyuda::fake()->preventStrayPrompts();
    $docente = User::factory()->docente()->create();

    $resultado = app(AsistenteAyudaService::class)->consultar($docente, 'receta de cocina con pollo');

    expect($resultado['estado'])->toBe(AsistenteAyudaService::ESTADO_SIN_COINCIDENCIAS)
        ->and($resultado['fuentes'])->toBe([]);

    AsistenteAyuda::assertNeverPrompted();
});

it('usa el respaldo local cuando el agente falla', function (): void {
    config([
        'ayuda.ia.habilitada' => true,
        'ayuda.ia.proveedor' => 'gemini',
        'ai.providers.gemini.key' => 'clave-de-prueba',
    ]);
    AsistenteAyuda::fake(function (): never {
        throw new RuntimeException('Fallo simulado del proveedor');
    });
    $docente = User::factory()->docente()->create();

    $resultado = app(AsistenteAyudaService::class)->consultar($docente, '¿Cómo registro las calificaciones?');

    expect($resultado['estado'])->toBe(AsistenteAyudaService::ESTADO_LOCAL)
        ->and($resultado['respuesta'])->toContain('Estos son los procedimientos relacionados')
        ->and($resultado['fuentes'])->not->toBeEmpty();
});

it('usa el respaldo local cuando la IA está habilitada pero no hay clave', function (): void {
    config([
        'ayuda.ia.habilitada' => true,
        'ayuda.ia.proveedor' => 'gemini',
        'ai.providers.gemini.key' => null,
    ]);
    $docente = User::factory()->docente()->create();

    $resultado = app(AsistenteAyudaService::class)->consultar($docente, '¿Cómo registro las calificaciones?');

    expect($resultado['estado'])->toBe(AsistenteAyudaService::ESTADO_LOCAL);
    AsistenteAyuda::assertNeverPrompted();
});

it('rechaza preguntas vacías o demasiado largas', function (): void {
    $docente = User::factory()->docente()->create();
    $servicio = app(AsistenteAyudaService::class);

    $vacia = $servicio->consultar($docente, '   ');
    $larga = $servicio->consultar($docente, str_repeat('a', 501));

    expect($vacia['estado'])->toBe(AsistenteAyudaService::ESTADO_INVALIDA)
        ->and($vacia['respuesta'])->toContain('Escriba una pregunta')
        ->and($larga['estado'])->toBe(AsistenteAyudaService::ESTADO_INVALIDA)
        ->and($larga['respuesta'])->toContain('500 caracteres');
});

it('aplica el límite configurable de consultas por hora', function (): void {
    config([
        'ayuda.ia.habilitada' => false,
        'ayuda.limite_consultas.por_hora' => 1,
    ]);
    $docente = User::factory()->docente()->create();
    $servicio = app(AsistenteAyudaService::class);

    $primera = $servicio->consultar($docente, '¿Cómo registro las calificaciones?');
    $segunda = $servicio->consultar($docente, '¿Cómo registro las calificaciones?');

    expect($primera['estado'])->not->toBe(AsistenteAyudaService::ESTADO_LIMITE)
        ->and($segunda['estado'])->toBe(AsistenteAyudaService::ESTADO_LIMITE)
        ->and($segunda['respuesta'])->toContain('límite de consultas por hora');
});

it('rechaza a usuarios que no son Secretario Académico ni Docente', function (): void {
    $administrador = User::factory()->administrador()->create();

    expect(fn () => app(AsistenteAyudaService::class)->consultar($administrador, '¿Cómo cambio mi contraseña?'))
        ->toThrow(AuthorizationException::class);
});
