<?php

namespace App\Services\Ayuda;

use Illuminate\Support\Str;

class NormalizadorAyuda
{
    /**
     * Palabras vacías y de cortesía que no aportan a la búsqueda.
     *
     * @var array<string, true>
     */
    private const PALABRAS_VACIAS = [
        'a' => true, 'al' => true, 'algo' => true, 'algun' => true, 'alguna' => true,
        'algunas' => true, 'alguno' => true, 'algunos' => true, 'ante' => true,
        'aqui' => true, 'asi' => true, 'bajo' => true, 'bien' => true, 'cada' => true,
        'como' => true, 'con' => true, 'contra' => true, 'cual' => true, 'cuales' => true,
        'cuando' => true, 'cuanto' => true, 'cuanta' => true, 'cuantos' => true,
        'cuantas' => true, 'de' => true, 'debe' => true, 'deben' => true, 'debo' => true,
        'del' => true, 'desde' => true, 'donde' => true, 'durante' => true, 'e' => true,
        'el' => true, 'ella' => true, 'ellas' => true, 'ello' => true, 'ellos' => true,
        'en' => true, 'entre' => true, 'era' => true, 'eran' => true, 'es' => true,
        'esa' => true, 'esas' => true, 'ese' => true, 'eso' => true, 'esos' => true,
        'esta' => true, 'estan' => true, 'estas' => true, 'este' => true, 'esto' => true,
        'estos' => true, 'favor' => true, 'fue' => true, 'fueron' => true, 'gracias' => true,
        'ha' => true, 'hace' => true, 'hacen' => true, 'hacer' => true, 'hago' => true,
        'han' => true, 'has' => true, 'hasta' => true, 'hay' => true, 'hola' => true,
        'la' => true, 'las' => true, 'le' => true, 'les' => true, 'lo' => true,
        'los' => true, 'mas' => true, 'me' => true, 'mi' => true, 'mis' => true,
        'mucho' => true, 'muy' => true, 'necesito' => true, 'ni' => true, 'no' => true,
        'nos' => true, 'o' => true, 'otra' => true, 'otro' => true, 'para' => true,
        'pero' => true, 'poco' => true, 'por' => true, 'porque' => true, 'puede' => true,
        'pueden' => true, 'puedo' => true, 'que' => true, 'quien' => true, 'quienes' => true,
        'se' => true, 'sea' => true, 'ser' => true, 'si' => true, 'sin' => true,
        'sobre' => true, 'son' => true, 'su' => true, 'sus' => true, 'tambien' => true,
        'te' => true, 'tengo' => true, 'tiene' => true, 'tienen' => true, 'todo' => true,
        'toda' => true, 'todos' => true, 'todas' => true, 'tu' => true, 'tus' => true,
        'u' => true, 'un' => true, 'una' => true, 'unas' => true, 'uno' => true,
        'unos' => true, 'usted' => true, 'ustedes' => true, 'y' => true, 'ya' => true,
    ];

    /**
     * Equivalencias entre formas verbales, plurales y sinónimos frecuentes.
     *
     * @var array<string, string>
     */
    private const EQUIVALENCIAS = [
        'alumno' => 'estudiante',
        'alumnos' => 'estudiante',
        'alumna' => 'estudiante',
        'alumnas' => 'estudiante',
        'estudiante' => 'estudiante',
        'estudiantes' => 'estudiante',
        'docente' => 'docente',
        'docentes' => 'docente',
        'profesor' => 'docente',
        'profesores' => 'docente',
        'profesora' => 'docente',
        'profesoras' => 'docente',
        'clave' => 'contrasena',
        'claves' => 'contrasena',
        'contrasena' => 'contrasena',
        'contrasenas' => 'contrasena',
        'password' => 'contrasena',
        'nota' => 'nota',
        'notas' => 'nota',
        'calificacion' => 'calificacion',
        'calificaciones' => 'calificacion',
        'calificar' => 'calificacion',
        'califico' => 'calificacion',
        'califique' => 'calificacion',
        'califica' => 'calificacion',
        'registrar' => 'registrar',
        'registro' => 'registrar',
        'registros' => 'registrar',
        'registre' => 'registrar',
        'registra' => 'registrar',
        'cierro' => 'cerrar',
        'cierre' => 'cerrar',
        'cierres' => 'cerrar',
        'cerrado' => 'cerrar',
        'cerrada' => 'cerrar',
        'cerrados' => 'cerrar',
        'cerradas' => 'cerrar',
        'cierra' => 'cerrar',
        'cerrar' => 'cerrar',
        'reabrir' => 'reabrir',
        'reapertura' => 'reabrir',
        'reabro' => 'reabrir',
        'reabierto' => 'reabrir',
        'reabierta' => 'reabrir',
        'reabre' => 'reabrir',
        'solicitar' => 'solicitar',
        'solicitud' => 'solicitar',
        'solicitudes' => 'solicitar',
        'solicito' => 'solicitar',
        'solicite' => 'solicitar',
        'solicita' => 'solicitar',
        'aprobar' => 'aprobar',
        'aprobacion' => 'aprobar',
        'aprueba' => 'aprobar',
        'apruebo' => 'aprobar',
        'apruebe' => 'aprobar',
        'rechazar' => 'rechazar',
        'rechazo' => 'rechazar',
        'rechaza' => 'rechazar',
        'configurar' => 'configurar',
        'configuracion' => 'configurar',
        'configuro' => 'configurar',
        'configura' => 'configurar',
        'asignar' => 'asignar',
        'asignacion' => 'asignar',
        'asigno' => 'asignar',
        'asigna' => 'asignar',
        'reasignar' => 'asignar',
        'reasignacion' => 'asignar',
        'reasigno' => 'asignar',
        'crear' => 'crear',
        'creo' => 'crear',
        'crea' => 'crear',
        'creacion' => 'crear',
        'cambio' => 'cambiar',
        'cambiar' => 'cambiar',
        'cambios' => 'cambiar',
        'cambia' => 'cambiar',
        'cambie' => 'cambiar',
        'consultar' => 'consultar',
        'consulta' => 'consultar',
        'consulto' => 'consultar',
        'consultas' => 'consultar',
        'descargar' => 'exportar',
        'descarga' => 'exportar',
        'descargo' => 'exportar',
        'exportar' => 'exportar',
        'exportacion' => 'exportar',
        'generar' => 'generar',
        'genero' => 'generar',
        'genera' => 'generar',
        'generacion' => 'generar',
        'acta' => 'acta',
        'actas' => 'acta',
        'boleta' => 'boleta',
        'boletas' => 'boleta',
        'seccion' => 'seccion',
        'secciones' => 'seccion',
        'periodo' => 'periodo',
        'periodos' => 'periodo',
        'programa' => 'programa',
        'programas' => 'programa',
        'plan' => 'plan',
        'planes' => 'plan',
        'curso' => 'curso',
        'cursos' => 'curso',
        'criterio' => 'criterio',
        'criterios' => 'criterio',
        'competencia' => 'competencia',
        'competencias' => 'competencia',
        'usuario' => 'usuario',
        'usuarios' => 'usuario',
        'perfil' => 'perfil',
        'perfiles' => 'perfil',
        'sesion' => 'sesion',
        'sesiones' => 'sesion',
        'iniciar' => 'iniciar',
        'inicio' => 'iniciar',
        'ingresar' => 'iniciar',
        'ingreso' => 'iniciar',
        'ingresa' => 'iniciar',
        'entrar' => 'iniciar',
        'evaluacion' => 'evaluacion',
        'evaluaciones' => 'evaluacion',
        'evaluar' => 'evaluacion',
        'evaluo' => 'evaluacion',
        'padron' => 'padron',
        'padrones' => 'padron',
        'trasladar' => 'trasladar',
        'traslado' => 'trasladar',
        'traslados' => 'trasladar',
        'traslada' => 'trasladar',
        'eliminar' => 'eliminar',
        'elimino' => 'eliminar',
        'elimina' => 'eliminar',
        'retirar' => 'eliminar',
        'retiro' => 'eliminar',
        'calcular' => 'calcular',
        'calculo' => 'calcular',
        'calcula' => 'calcular',
        'calculan' => 'calcular',
        'promedio' => 'promedio',
        'promedios' => 'promedio',
        'aprobado' => 'aprobar',
        'desaprobar' => 'desaprobar',
        'desaprobado' => 'desaprobar',
        'bloquear' => 'bloquear',
        'bloqueo' => 'bloquear',
        'bloqueado' => 'bloquear',
        'bloqueada' => 'bloquear',
        'editar' => 'editar',
        'edito' => 'editar',
        'edita' => 'editar',
        'modificar' => 'editar',
        'modifico' => 'editar',
        'modifica' => 'editar',
        'vigente' => 'vigente',
        'vigencia' => 'vigente',
        'activar' => 'activar',
        'activo' => 'activar',
        'activa' => 'activar',
        'activacion' => 'activar',
    ];

    /**
     * Devuelve los términos normalizados de un texto, conservando repeticiones.
     *
     * @return array<int, string>
     */
    public function tokens(string $texto): array
    {
        $normalizado = Str::ascii(Str::lower($texto));
        $partes = preg_split('/[^a-z0-9]+/', $normalizado, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = [];

        foreach ($partes as $parte) {
            if (isset(self::PALABRAS_VACIAS[$parte])) {
                continue;
            }

            $token = self::EQUIVALENCIAS[$parte] ?? $parte;

            if (strlen($token) > 4 && str_ends_with($token, 's') && ! str_ends_with($token, 'ss')) {
                $token = substr($token, 0, -1);
            }

            if (isset(self::PALABRAS_VACIAS[$token])) {
                continue;
            }

            $tokens[] = $token;
        }

        return $tokens;
    }
}
