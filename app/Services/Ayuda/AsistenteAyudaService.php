<?php

namespace App\Services\Ayuda;

use App\Ai\Agents\AsistenteAyuda;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class AsistenteAyudaService
{
    public const ESTADO_IA = 'ia';

    public const ESTADO_LOCAL = 'local';

    public const ESTADO_SIN_COINCIDENCIAS = 'sin_coincidencias';

    public const ESTADO_INVALIDA = 'invalida';

    public const ESTADO_LIMITE = 'limite';

    public const MENSAJE_SIN_COINCIDENCIAS = 'No se encontró información sobre esa consulta en la ayuda disponible para su rol. Reformule la pregunta o consulte los procedimientos disponibles en el menú.';

    public const MENSAJE_LIMITE = 'Ha alcanzado el límite de consultas por hora. Inténtelo nuevamente más tarde.';

    public function __construct(
        private ContenidoAyudaService $contenido,
        private RecuperadorAyudaService $recuperador,
    ) {}

    public function rolParaUsuario(?User $usuario): ?string
    {
        if ($usuario === null) {
            return null;
        }

        if ($usuario->esSecretarioAcademico()) {
            return 'secretario';
        }

        if ($usuario->esDocente()) {
            return 'docente';
        }

        return null;
    }

    public function iaDisponible(): bool
    {
        if (! (bool) config('ayuda.ia.habilitada', false)) {
            return false;
        }

        if (AsistenteAyuda::isFaked()) {
            return true;
        }

        $proveedor = $this->proveedorIa();
        $clave = config("ai.providers.{$proveedor}.key");

        return filled($clave);
    }

    /**
     * Responde una consulta de ayuda respetando el rol y el aislamiento del contenido.
     *
     * @return array{estado: string, pregunta: string, respuesta: string, fuentes: array<int, array{titulo: string, encabezado: string, articulo: string}>}
     *
     * @throws AuthorizationException
     */
    public function consultar(User $usuario, string $pregunta): array
    {
        $rol = $this->rolParaUsuario($usuario);

        if ($rol === null) {
            throw new AuthorizationException('No tiene permiso para usar el asistente de ayuda.');
        }

        $pregunta = trim($pregunta);

        if ($pregunta === '') {
            return $this->resultado(
                self::ESTADO_INVALIDA,
                $pregunta,
                'Escriba una pregunta para consultar la ayuda.',
            );
        }

        $maximoCaracteres = (int) config('ayuda.max_caracteres_pregunta', 500);

        if (mb_strlen($pregunta) > $maximoCaracteres) {
            return $this->resultado(
                self::ESTADO_INVALIDA,
                $pregunta,
                "La pregunta no puede superar los {$maximoCaracteres} caracteres.",
            );
        }

        $claveLimite = 'asistente-ayuda:'.$usuario->getKey();
        $maximoConsultas = max(1, (int) config('ayuda.limite_consultas.por_hora', 30));

        if (RateLimiter::tooManyAttempts($claveLimite, $maximoConsultas)) {
            return $this->resultado(self::ESTADO_LIMITE, $pregunta, self::MENSAJE_LIMITE);
        }

        RateLimiter::hit($claveLimite, 3600);

        $fragmentos = $this->recuperador->recuperar(
            $pregunta,
            $this->contenido->fragmentos($rol),
        );

        if ($fragmentos === []) {
            return $this->resultado(
                self::ESTADO_SIN_COINCIDENCIAS,
                $pregunta,
                self::MENSAJE_SIN_COINCIDENCIAS,
            );
        }

        $fuentes = $this->armarFuentes($fragmentos);

        if ($this->iaDisponible()) {
            try {
                $respuesta = $this->generarConIa($rol, $pregunta, $fragmentos);

                if (trim($respuesta) !== '') {
                    return $this->resultado(self::ESTADO_IA, $pregunta, trim($respuesta), $fuentes);
                }
            } catch (Throwable $exception) {
                Log::warning('Asistente de ayuda: fallo del proveedor de IA; se usa el respaldo local.', [
                    'proveedor' => $this->proveedorIa(),
                    'error' => $exception::class,
                ]);
            }
        }

        return $this->resultado(
            self::ESTADO_LOCAL,
            $pregunta,
            $this->respuestaLocal($fragmentos),
            $fuentes,
        );
    }

    /**
     * @return array{estado: string, pregunta: string, respuesta: string, fuentes: array<int, array{titulo: string, encabezado: string, articulo: string}>}
     */
    private function resultado(string $estado, string $pregunta, string $respuesta, array $fuentes = []): array
    {
        return [
            'estado' => $estado,
            'pregunta' => $pregunta,
            'respuesta' => $respuesta,
            'fuentes' => $fuentes,
        ];
    }

    /**
     * @param  array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string, puntuacion: float}>  $fragmentos
     * @return array<int, array{titulo: string, encabezado: string, articulo: string}>
     */
    private function armarFuentes(array $fragmentos): array
    {
        $fuentes = [];

        foreach ($fragmentos as $fragmento) {
            $clave = $fragmento['articulo'].'|'.$fragmento['encabezado'];

            if (isset($fuentes[$clave])) {
                continue;
            }

            $fuentes[$clave] = [
                'titulo' => $fragmento['titulo'],
                'encabezado' => $fragmento['encabezado'],
                'articulo' => $fragmento['articulo'],
            ];
        }

        return array_values($fuentes);
    }

    /**
     * @param  array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string, puntuacion: float}>  $fragmentos
     */
    private function respuestaLocal(array $fragmentos): string
    {
        $partes = [];

        foreach ($fragmentos as $fragmento) {
            $partes[] = '### '.$fragmento['titulo'].' — '.$fragmento['encabezado']."\n\n".$fragmento['contenido'];
        }

        return "Estos son los procedimientos relacionados encontrados en la ayuda:\n\n".implode("\n\n", $partes);
    }

    /**
     * @param  array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string, puntuacion: float}>  $fragmentos
     */
    private function generarConIa(string $rol, string $pregunta, array $fragmentos): string
    {
        $proveedor = $this->proveedorIa();
        $modelo = trim((string) config('ayuda.ia.modelo', '')) ?: null;
        $tiempoEspera = max(1, (int) config('ayuda.ia.tiempo_espera', 25));

        $respuesta = AsistenteAyuda::make()->prompt(
            $this->construirPrompt($rol, $pregunta, $fragmentos),
            provider: $proveedor,
            model: $modelo,
            timeout: $tiempoEspera,
        );

        return (string) $respuesta->text;
    }

    private function proveedorIa(): string
    {
        $proveedor = trim((string) config('ayuda.ia.proveedor', ''));

        if ($proveedor !== '') {
            return $proveedor;
        }

        return (string) config('ai.default', 'gemini');
    }

    /**
     * @param  array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string, puntuacion: float}>  $fragmentos
     */
    private function construirPrompt(string $rol, string $pregunta, array $fragmentos): string
    {
        $rolVisible = $rol === 'secretario' ? 'Secretario Académico' : 'Docente';
        $contexto = [];

        foreach ($fragmentos as $indice => $fragmento) {
            $contexto[] = '[Fragmento '.($indice + 1).'] Artículo: '.$fragmento['titulo'].' | Sección: '.$fragmento['encabezado']."\n".$fragmento['contenido'];
        }

        return "Rol del usuario: {$rolVisible}\n\n"
            ."Pregunta del usuario:\n{$pregunta}\n\n"
            ."Fragmentos de ayuda autorizados para este rol:\n".implode("\n\n", $contexto)."\n\n"
            .'Responde únicamente con la información de estos fragmentos.';
    }
}
