<?php

namespace App\Services\Ayuda;

class RecuperadorAyudaService
{
    public function __construct(private NormalizadorAyuda $normalizador) {}

    /**
     * Recupera los fragmentos más similares a la pregunta mediante TF-IDF y coseno.
     *
     * @param  array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string}>  $fragmentos
     * @return array<int, array{articulo: string, titulo: string, encabezado: string, roles: array<int, string>, orden: int, contenido: string, puntuacion: float}>
     */
    public function recuperar(
        string $pregunta,
        array $fragmentos,
        ?int $limite = null,
        ?float $similitudMinima = null,
    ): array {
        if ($fragmentos === []) {
            return [];
        }

        $tokensPregunta = $this->normalizador->tokens($pregunta);

        if ($tokensPregunta === []) {
            return [];
        }

        $limite ??= (int) config('ayuda.recuperacion.limite_fragmentos', 4);
        $similitudMinima ??= (float) config('ayuda.recuperacion.similitud_minima', 0.10);

        $documentos = [];
        $frecuenciaDocumental = [];

        foreach ($fragmentos as $indice => $fragmento) {
            $tokensDocumento = $this->normalizador->tokens(
                $fragmento['titulo'].' '.$fragmento['titulo'].' '.$fragmento['encabezado'].' '.$fragmento['encabezado'].' '.$fragmento['contenido'],
            );
            $frecuencias = array_count_values($tokensDocumento);

            $documentos[$indice] = [
                'fragmento' => $fragmento,
                'frecuencias' => $frecuencias,
                'tokens' => count($tokensDocumento),
            ];

            foreach (array_keys($frecuencias) as $termino) {
                $frecuenciaDocumental[$termino] = ($frecuenciaDocumental[$termino] ?? 0) + 1;
            }
        }

        $totalDocumentos = count($documentos);

        $idf = function (string $termino) use ($frecuenciaDocumental, $totalDocumentos): float {
            return log(($totalDocumentos + 1) / (($frecuenciaDocumental[$termino] ?? 0) + 1)) + 1.0;
        };

        $frecuenciasPregunta = array_count_values($tokensPregunta);
        $vectorPregunta = [];

        foreach ($frecuenciasPregunta as $termino => $frecuencia) {
            $vectorPregunta[$termino] = (1 + log($frecuencia)) * $idf($termino);
        }

        $normaPregunta = sqrt(array_sum(array_map(fn (float $valor): float => $valor * $valor, $vectorPregunta)));

        if ($normaPregunta <= 0.0) {
            return [];
        }

        $resultados = [];

        foreach ($documentos as $documento) {
            $fragmento = $documento['fragmento'];
            $frecuencias = $documento['frecuencias'];

            $normaDocumento = 0.0;
            foreach ($frecuencias as $termino => $frecuencia) {
                $peso = (1 + log($frecuencia)) * $idf((string) $termino);
                $normaDocumento += $peso * $peso;
            }
            $normaDocumento = sqrt($normaDocumento);

            if ($normaDocumento <= 0.0) {
                continue;
            }

            $productoPunto = 0.0;

            foreach ($vectorPregunta as $termino => $pesoPregunta) {
                if (! isset($frecuencias[$termino])) {
                    continue;
                }

                $pesoDocumento = (1 + log($frecuencias[$termino])) * $idf((string) $termino);
                $productoPunto += $pesoPregunta * $pesoDocumento;
            }

            $similitud = $productoPunto / ($normaPregunta * $normaDocumento);

            if ($similitud >= $similitudMinima) {
                $resultados[] = [...$fragmento, 'puntuacion' => round($similitud, 6)];
            }
        }

        usort($resultados, fn (array $a, array $b): int => $b['puntuacion'] <=> $a['puntuacion']);

        return array_slice($resultados, 0, max(1, $limite));
    }
}
