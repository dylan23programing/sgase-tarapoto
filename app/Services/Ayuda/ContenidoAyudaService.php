<?php

namespace App\Services\Ayuda;

use InvalidArgumentException;

class ContenidoAyudaService
{
    /**
     * Roles que pueden acceder al asistente y figurar en los artículos.
     *
     * @var array<int, string>
     */
    public const ROLES_PERMITIDOS = ['secretario', 'docente'];

    /**
     * Devuelve los fragmentos de ayuda permitidos para el rol indicado.
     *
     * @return array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string}>
     */
    public function fragmentos(string $rol): array
    {
        $this->validarRol($rol);
        $fragmentos = [];

        foreach ($this->articulos() as $articulo) {
            if (! in_array($rol, $articulo['roles'], true)) {
                continue;
            }

            foreach ($this->dividirEnFragmentos($articulo) as $fragmento) {
                $fragmentos[] = $fragmento;
            }
        }

        return $fragmentos;
    }

    /**
     * Devuelve las preguntas sugeridas de los artículos permitidos para el rol.
     *
     * @return array<int, string>
     */
    public function preguntasSugeridas(string $rol): array
    {
        $this->validarRol($rol);
        $preguntas = [];

        foreach ($this->articulos() as $articulo) {
            if (! in_array($rol, $articulo['roles'], true)) {
                continue;
            }

            foreach ($articulo['preguntas'] as $pregunta) {
                if (! in_array($pregunta, $preguntas, true)) {
                    $preguntas[] = $pregunta;
                }
            }
        }

        return $preguntas;
    }

    public function validarRol(string $rol): void
    {
        if (! in_array($rol, self::ROLES_PERMITIDOS, true)) {
            throw new InvalidArgumentException("El rol [{$rol}] no está permitido para el asistente de ayuda.");
        }
    }

    /**
     * Carga y valida todos los artículos Markdown de la carpeta configurada.
     *
     * @return array<int, array{titulo: string, roles: array<int, string>, preguntas: array<int, string>, articulo: string, contenido: string}>
     */
    private function articulos(): array
    {
        $ruta = rtrim((string) config('ayuda.ruta_articulos', resource_path('ayuda')), DIRECTORY_SEPARATOR);

        if (! is_dir($ruta)) {
            return [];
        }

        $archivos = glob($ruta.DIRECTORY_SEPARATOR.'*.md') ?: [];
        sort($archivos);

        $articulos = [];

        foreach ($archivos as $archivo) {
            $contenidoArchivo = file_get_contents($archivo);

            if ($contenidoArchivo === false) {
                throw new InvalidArgumentException('No se pudo leer el artículo de ayuda ['.basename($archivo).'].');
            }

            $articulos[] = $this->parsearArticulo($contenidoArchivo, basename($archivo));
        }

        return $articulos;
    }

    /**
     * @return array{titulo: string, roles: array<int, string>, preguntas: array<int, string>, articulo: string, contenido: string}
     */
    private function parsearArticulo(string $contenido, string $archivo): array
    {
        if (! preg_match('/\A---\r?\n(.*?)\r?\n---\r?\n?(.*)\z/s', $contenido, $coincidencia)) {
            throw new InvalidArgumentException("El artículo de ayuda [{$archivo}] no tiene metadatos válidos.");
        }

        $metadatos = [];
        $lineas = preg_split('/\r?\n/', trim($coincidencia[1])) ?: [];

        foreach ($lineas as $linea) {
            if ($linea === '') {
                continue;
            }

            if (! str_contains($linea, ':')) {
                throw new InvalidArgumentException("El artículo de ayuda [{$archivo}] tiene una línea de metadatos inválida.");
            }

            [$clave, $valor] = explode(':', $linea, 2);
            $metadatos[trim($clave)] = trim($valor);
        }

        $titulo = $metadatos['titulo'] ?? '';

        if ($titulo === '') {
            throw new InvalidArgumentException("El artículo de ayuda [{$archivo}] no define el título.");
        }

        $roles = array_values(array_filter(array_map(
            fn (string $rol): string => strtolower(trim($rol)),
            explode(',', $metadatos['roles'] ?? ''),
        )));

        if ($roles === []) {
            throw new InvalidArgumentException("El artículo de ayuda [{$archivo}] no define roles permitidos.");
        }

        foreach ($roles as $rol) {
            if (! in_array($rol, self::ROLES_PERMITIDOS, true)) {
                throw new InvalidArgumentException("El artículo de ayuda [{$archivo}] contiene el rol no permitido [{$rol}].");
            }
        }

        $preguntas = array_values(array_filter(array_map(
            fn (string $pregunta): string => trim($pregunta),
            explode('|', $metadatos['preguntas'] ?? ''),
        )));

        return [
            'titulo' => $titulo,
            'roles' => array_values(array_unique($roles)),
            'preguntas' => $preguntas,
            'articulo' => $archivo,
            'contenido' => $coincidencia[2],
        ];
    }

    /**
     * @param  array{titulo: string, roles: array<int, string>, preguntas: array<int, string>, articulo: string, contenido: string}  $articulo
     * @return array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string}>
     */
    private function dividirEnFragmentos(array $articulo): array
    {
        $contenido = $articulo['contenido'];
        $fragmentos = [];
        $orden = 1;

        preg_match_all('/^##\s+(.+)$/m', $contenido, $encabezados, PREG_OFFSET_CAPTURE);

        if ($encabezados[0] === []) {
            $cuerpo = trim($contenido);

            if ($cuerpo !== '') {
                $fragmentos[] = [
                    'articulo' => $articulo['articulo'],
                    'titulo' => $articulo['titulo'],
                    'encabezado' => $articulo['titulo'],
                    'roles' => $articulo['roles'],
                    'orden' => $orden,
                    'contenido' => $cuerpo,
                ];
            }

            return $fragmentos;
        }

        $introduccion = trim(substr($contenido, 0, $encabezados[0][0][1]));

        if ($introduccion !== '') {
            $fragmentos[] = [
                'articulo' => $articulo['articulo'],
                'titulo' => $articulo['titulo'],
                'encabezado' => $articulo['titulo'],
                'roles' => $articulo['roles'],
                'orden' => $orden++,
                'contenido' => $introduccion,
            ];
        }

        $total = count($encabezados[0]);

        for ($i = 0; $i < $total; $i++) {
            $coincidencia = $encabezados[0][$i][0];
            $posicion = $encabezados[0][$i][1];
            $encabezado = trim($encabezados[1][$i][0]);
            $inicioCuerpo = $posicion + strlen($coincidencia);
            $finCuerpo = $i + 1 < $total ? $encabezados[0][$i + 1][1] : strlen($contenido);
            $cuerpo = trim(substr($contenido, $inicioCuerpo, $finCuerpo - $inicioCuerpo));

            if ($cuerpo === '') {
                continue;
            }

            $fragmentos[] = [
                'articulo' => $articulo['articulo'],
                'titulo' => $articulo['titulo'],
                'encabezado' => $encabezado,
                'roles' => $articulo['roles'],
                'orden' => $orden++,
                'contenido' => $cuerpo,
            ];
        }

        return $fragmentos;
    }
}
