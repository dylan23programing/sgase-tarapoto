<?php

use App\Ai\Agents\AsistenteAyuda as AgenteAsistenteAyuda;
use App\Filament\Pages\AsistenteAyuda;
use App\Models\User;
use App\Services\Ayuda\AsistenteAyudaService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Cache::flush();
});

it('permite el acceso al Secretario Académico y al Docente', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $docente = User::factory()->docente()->create();

    $this->actingAs($secretario)->get(AsistenteAyuda::getUrl())->assertOk();
    $this->actingAs($docente)->get(AsistenteAyuda::getUrl())->assertOk();
});

it('deniega el acceso al Administrador del Sistema y redirige a invitados', function (): void {
    $administrador = User::factory()->administrador()->create();

    $this->actingAs($administrador)->get(AsistenteAyuda::getUrl())->assertForbidden();
    auth()->logout();
    $this->get(AsistenteAyuda::getUrl())->assertRedirect('/admin/login');
});

it('muestra sugerencias y aviso de privacidad según el rol', function (): void {
    $secretario = User::factory()->secretarioAcademico()->create();
    $docente = User::factory()->docente()->create();

    Livewire::actingAs($secretario)
        ->test(AsistenteAyuda::class)
        ->assertOk()
        ->assertSee('Privacidad')
        ->assertSee('no escriba datos personales de estudiantes')
        ->assertSee('¿Cómo creo una sección?')
        ->assertDontSee('¿Cómo configuro la evaluación de un curso?');

    Livewire::actingAs($docente)
        ->test(AsistenteAyuda::class)
        ->assertOk()
        ->assertSee('Privacidad')
        ->assertSee('¿Cómo configuro la evaluación de un curso?')
        ->assertDontSee('¿Cómo creo una sección?');
});

it('responde localmente, muestra fuentes y limpia la pregunta', function (): void {
    config(['ayuda.ia.habilitada' => false]);
    $docente = User::factory()->docente()->create();

    $componente = Livewire::actingAs($docente)
        ->test(AsistenteAyuda::class)
        ->set('pregunta', '¿Cómo registro las calificaciones?')
        ->call('enviar')
        ->assertSet('pregunta', '')
        ->assertSee('Respuesta local de respaldo')
        ->assertSee('Fuentes')
        ->assertSee('Registrar calificaciones');

    expect($componente->get('conversacion'))->toHaveCount(1);
});

it('permite consultar una pregunta sugerida', function (): void {
    config(['ayuda.ia.habilitada' => false]);
    $docente = User::factory()->docente()->create();

    $componente = Livewire::actingAs($docente)
        ->test(AsistenteAyuda::class)
        ->call('preguntarSugerida', '¿Cómo registro las calificaciones?')
        ->assertSet('pregunta', '');

    expect($componente->get('conversacion'))->toHaveCount(1);
});

it('muestra el error de pregunta inválida y no agrega al historial', function (): void {
    $docente = User::factory()->docente()->create();
    $componente = Livewire::actingAs($docente)->test(AsistenteAyuda::class);

    $componente->set('pregunta', '   ')
        ->call('enviar')
        ->assertSee('Escriba una pregunta para consultar la ayuda.');

    expect($componente->get('conversacion'))->toBe([]);

    $componente->set('pregunta', str_repeat('a', 501))
        ->call('enviar')
        ->assertSee('500 caracteres');

    expect($componente->get('conversacion'))->toBe([]);
});

it('limpia la conversación efímera', function (): void {
    config(['ayuda.ia.habilitada' => false]);
    $docente = User::factory()->docente()->create();

    $componente = Livewire::actingAs($docente)
        ->test(AsistenteAyuda::class)
        ->set('pregunta', '¿Cómo registro las calificaciones?')
        ->call('enviar');

    expect($componente->get('conversacion'))->toHaveCount(1);

    $componente->call('limpiar')
        ->assertSee('Conversación limpia');

    expect($componente->get('conversacion'))->toBe([])
        ->and($componente->get('error'))->toBeNull();
});

it('muestra el estado de límite alcanzado en la página', function (): void {
    config([
        'ayuda.ia.habilitada' => false,
        'ayuda.limite_consultas.por_hora' => 1,
    ]);
    $docente = User::factory()->docente()->create();
    $componente = Livewire::actingAs($docente)->test(AsistenteAyuda::class);

    $componente->set('pregunta', '¿Cómo registro las calificaciones?')->call('enviar');
    $componente->set('pregunta', '¿Cómo registro las calificaciones?')
        ->call('enviar')
        ->assertSee(AsistenteAyudaService::MENSAJE_LIMITE);
});

it('muestra la respuesta de IA y evita inyectar HTML crudo', function (): void {
    config([
        'ayuda.ia.habilitada' => true,
        'ayuda.ia.proveedor' => 'gemini',
        'ai.providers.gemini.key' => 'clave-de-prueba',
    ]);
    AgenteAsistenteAyuda::fake(['Use **Mis cursos**. <script>alert("respuesta")</script>']);
    $docente = User::factory()->docente()->create();

    $componente = Livewire::actingAs($docente)
        ->test(AsistenteAyuda::class)
        ->set('pregunta', '<script>alert("pregunta")</script> ¿Cómo registro las calificaciones?')
        ->call('enviar')
        ->assertSee('Respuesta con IA');

    $html = $componente->html();

    expect($html)->not->toContain('<script>alert("respuesta")</script>')
        ->and($html)->not->toContain('<script>alert("pregunta")</script>')
        ->and($html)->toContain('<strong>Mis cursos</strong>');
});
