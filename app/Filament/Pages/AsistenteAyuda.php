<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Ayuda\AsistenteAyudaService;
use App\Services\Ayuda\ContenidoAyudaService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class AsistenteAyuda extends Page
{
    public static function canAccess(): bool
    {
        $usuario = auth()->user();

        return $usuario instanceof User
            && ($usuario->esSecretarioAcademico() || $usuario->esDocente());
    }

    protected static ?string $title = 'Asistente de ayuda';

    protected static ?string $navigationLabel = 'Asistente de ayuda';

    protected static string|\UnitEnum|null $navigationGroup = 'Ayuda';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected string $view = 'filament.pages.asistente-ayuda';

    public string $pregunta = '';

    /**
     * Historial efímero de la conversación actual. No se persiste en base de datos.
     *
     * @var array<int, array{estado: string, pregunta: string, respuesta: string, fuentes: array<int, array{titulo: string, encabezado: string, articulo: string}>}>
     */
    public array $conversacion = [];

    public ?string $error = null;

    public bool $limpiada = false;

    public function enviar(): void
    {
        abort_unless(static::canAccess(), 403);

        $usuario = auth()->user();

        if (! $usuario instanceof User) {
            abort(403);
        }

        $resultado = app(AsistenteAyudaService::class)->consultar($usuario, $this->pregunta);

        if (in_array($resultado['estado'], [
            AsistenteAyudaService::ESTADO_INVALIDA,
            AsistenteAyudaService::ESTADO_LIMITE,
        ], true)) {
            $this->error = $resultado['respuesta'];
            $this->limpiada = false;

            return;
        }

        $this->error = null;
        $this->limpiada = false;
        $this->conversacion[] = $resultado;
        $this->pregunta = '';
    }

    public function preguntarSugerida(string $pregunta): void
    {
        $this->pregunta = $pregunta;
        $this->enviar();
    }

    public function limpiar(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->conversacion = [];
        $this->error = null;
        $this->pregunta = '';
        $this->limpiada = true;
    }

    /**
     * @return array<int, string>
     */
    public function preguntasSugeridas(): array
    {
        $usuario = auth()->user();

        if (! $usuario instanceof User) {
            return [];
        }

        $servicio = app(AsistenteAyudaService::class);
        $rol = $servicio->rolParaUsuario($usuario);

        if ($rol === null) {
            return [];
        }

        return app(ContenidoAyudaService::class)->preguntasSugeridas($rol);
    }

    public function iaDisponible(): bool
    {
        return app(AsistenteAyudaService::class)->iaDisponible();
    }
}
