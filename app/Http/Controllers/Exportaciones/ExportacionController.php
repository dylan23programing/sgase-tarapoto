<?php

namespace App\Http\Controllers\Exportaciones;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Exportaciones\ExportacionService;
use App\Services\Exportaciones\ExportarActaService;
use App\Services\Exportaciones\ExportarBoletaService;
use Illuminate\Http\Request;

class ExportacionController extends Controller
{
    public function __construct(
        private ExportacionService $exportacionService,
        private ExportarActaService $exportarActaService,
        private ExportarBoletaService $exportarBoletaService,
    ) {}

    public function acta(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->esSecretarioAcademico()) {
            abort(403, 'No autorizado.');
        }

        $data = $request->validate([
            'programa_id' => ['required', 'integer'],
            'periodo_id' => ['required', 'integer'],
            'ciclo' => ['required', 'integer'],
            'seccion_id' => ['required', 'integer'],
            'acta_escuela' => ['nullable', 'string', 'max:255'],
            'acta_codigo_modular' => ['nullable', 'string', 'max:255'],
            'acta_rm_licenciamiento' => ['nullable', 'string', 'max:255'],
            'acta_direccion' => ['nullable', 'string', 'max:255'],
            'acta_direccion_general' => ['nullable', 'string', 'max:255'],
            'acta_rd_encargatura' => ['nullable', 'string', 'max:255'],
            'acta_modalidad' => ['nullable', 'string', 'max:255'],
            'acta_turno' => ['nullable', 'string', 'max:255'],
        ]);

        $seccion = $this->exportacionService->resolverSeccion(
            (int) $data['programa_id'],
            (int) $data['periodo_id'],
            (int) $data['ciclo'],
            (int) $data['seccion_id'],
        );

        $motivo = $this->exportacionService->validarCierres($seccion);
        if ($motivo !== null) {
            abort(422, 'No se puede generar el acta: '.$motivo);
        }

        $marcasAntes = $this->exportacionService->marcasCierre($seccion);
        $datos = $this->exportacionService->datosActa($seccion);
        $datos['institucion'] = [
            'escuela' => $data['acta_escuela'] ?? null,
            'codigo_modular' => $data['acta_codigo_modular'] ?? null,
            'rm_licenciamiento' => $data['acta_rm_licenciamiento'] ?? null,
            'direccion' => $data['acta_direccion'] ?? null,
            'direccion_general' => $data['acta_direccion_general'] ?? null,
            'rd_encargatura' => $data['acta_rd_encargatura'] ?? null,
            'modalidad' => $data['acta_modalidad'] ?? null,
            'turno' => $data['acta_turno'] ?? null,
        ];
        $path = $this->exportarActaService->generar($datos);

        $marcasDespues = $this->exportacionService->marcasCierre($seccion);
        if ($marcasAntes !== $marcasDespues) {
            @unlink($path);
            abort(409, 'Los cierres cambiaron durante la generación. Intente nuevamente.');
        }

        $filename = 'acta_'.$datos['programa'].'_'.$datos['periodo'].'_'.$datos['ciclo'].'_'.$datos['seccion'].'.xlsx';
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    public function boleta(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->esSecretarioAcademico()) {
            abort(403, 'No autorizado.');
        }

        $data = $request->validate([
            'estudiante_id' => ['required', 'integer'],
            'periodo_id' => ['required', 'integer'],
        ]);

        $padron = $this->exportacionService->resolverEstudiantePeriodo(
            (int) $data['estudiante_id'],
            (int) $data['periodo_id'],
        );

        $seccion = $padron->seccion;

        $motivo = $this->exportacionService->validarCierres($seccion);
        if ($motivo !== null) {
            abort(422, 'No se puede generar la boleta: '.$motivo);
        }

        $marcasAntes = $this->exportacionService->marcasCierre($seccion);
        $datos = $this->exportacionService->datosBoleta($padron);
        $path = $this->exportarBoletaService->generar($datos);

        $marcasDespues = $this->exportacionService->marcasCierre($seccion);
        if ($marcasAntes !== $marcasDespues) {
            @unlink($path);
            abort(409, 'Los cierres cambiaron durante la generación. Intente nuevamente.');
        }

        $filename = 'boleta_'.$datos['estudiante'].'_'.$datos['periodo'].'.xlsx';
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
