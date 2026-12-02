<?php

namespace App\Filament\Pages;

use App\Models\CalificacionCriterio;
use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use App\Models\PeriodoAcademico;
use App\Models\ProgramaEstudio;
use App\Models\Seccion;
use App\Services\Academico\CerrarCursoService;
use App\Services\Academico\ReaperturaCursoService;
use App\Services\Docentes\ProgresoCursoService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class RevisionCierre extends Page
{
    public static function canAccess(): bool
    {
        return auth()->user()?->esSecretarioAcademico() ?? false;
    }

    protected static ?string $title = 'Revisión y cierre';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|\UnitEnum|null $navigationGroup = 'Secretaría';

    protected string $view = 'filament.pages.revision-cierre';

    public ?int $programaId = null;

    public ?int $periodoId = null;

    public ?int $cicloId = null;

    public ?int $seccionId = null;

    public ?int $estudianteId = null;

    public ?int $periodoBoletaId = null;

    public ?int $cursoACerrarId = null;

    public array $pendientesCierre = [];

    public bool $cierreMasivo = false;

    public array $cursosListosMasivo = [];

    public bool $modalActa = false;

    public string $actaEscuela = 'E.E.S.P.P. "TARAPOTO"';

    public string $actaCodigoModular = '0273979';

    public string $actaRmLicenciamiento = 'RM Nº 220-2024-MINEDU';

    public string $actaDireccion = 'JR ORELLANA 237';

    public string $actaDireccionGeneral = '';

    public string $actaRdEncargatura = 'RDR Nº 4258-2024-GRSM/DRE';

    public string $actaModalidad = 'PRESENCIAL';

    public string $actaTurno = 'TARDE';

    public function mount(): void
    {
        $this->actaDireccionGeneral = (string) config('institucion.autoridad_nombre', '');
    }

    public function abrirCierre(int $cursoId): void
    {
        $curso = CursoProgramado::with(['curso', 'competencias.criterios'])->findOrFail($cursoId);

        $pendientes = [];
        $padron = PadronSeccion::query()->where('seccion_id', $curso->seccion_id)->get();
        $criterios = $curso->competencias()->with('criterios')->get()->pluck('criterios')->flatten();
        $calificaciones = CalificacionCriterio::query()
            ->whereIn('padron_seccion_id', $padron->pluck('id'))
            ->whereIn('criterio_evaluacion_id', $criterios->pluck('id'))
            ->get()
            ->keyBy(fn ($c) => $c->padron_seccion_id.'-'.$c->criterio_evaluacion_id);

        foreach ($padron as $estudiante) {
            foreach ($criterios as $criterio) {
                $registro = $calificaciones->get($estudiante->getKey().'-'.$criterio->getKey());
                if ($registro === null || $registro->nivel === null) {
                    $pendientes[] = $estudiante->estudiante?->nombreCompleto().' — Competencia '.$criterio->competencia->posicion.' · Criterio '.$criterio->posicion;
                }
            }
        }

        $this->cursoACerrarId = $cursoId;
        $this->pendientesCierre = $pendientes;
    }

    public function cancelarCierre(): void
    {
        $this->cursoACerrarId = null;
        $this->pendientesCierre = [];
    }

    public function confirmarCierre(): void
    {
        if ($this->cursoACerrarId === null) {
            return;
        }

        $curso = CursoProgramado::findOrFail($this->cursoACerrarId);
        try {
            app(CerrarCursoService::class)->cerrar($curso, Auth::user());
            Notification::make()->success()->title('Curso cerrado')->send();
        } catch (\Throwable $e) {
            Notification::make()->danger()->title('No se pudo cerrar')->body($e->getMessage())->send();
        } finally {
            $this->cancelarCierre();
        }
    }

    public function cerrar(int $cursoId): void
    {
        $this->abrirCierre($cursoId);
    }

    public function cursosDeSeccion(): Collection
    {
        if (! $this->seccionId) {
            return collect();
        }

        return CursoProgramado::query()
            ->where('seccion_id', $this->seccionId)
            ->with(['curso', 'docente.user', 'resultados', 'solicitudesReapertura'])
            ->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ProgramaEstudio>
     */
    public function programas(): \Illuminate\Database\Eloquent\Collection
    {
        return ProgramaEstudio::query()->orderBy('nombre')->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, PeriodoAcademico>
     */
    public function periodos(): \Illuminate\Database\Eloquent\Collection
    {
        return PeriodoAcademico::query()->orderBy('identificador')->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Seccion>
     */
    public function seccionesDisponibles(): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->programaId || ! $this->periodoId || ! $this->cicloId) {
            return collect();
        }

        return Seccion::query()
            ->where('periodo_academico_id', $this->periodoId)
            ->where('ciclo', $this->cicloId)
            ->with('plan')
            ->get()
            ->filter(fn (Seccion $seccion): bool => $seccion->plan?->programa_estudio_id === (int) $this->programaId)
            ->values();
    }

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $progresoCache = [];

    /**
     * @return array<string, mixed>
     */
    public function progreso(CursoProgramado $curso): array
    {
        $key = $curso->getKey();

        if (! isset($this->progresoCache[$key])) {
            $this->progresoCache[$key] = app(ProgresoCursoService::class)->calcular($curso);
        }

        return $this->progresoCache[$key];
    }

    public function abrirCierreMasivo(): void
    {
        if (! $this->seccionId) {
            return;
        }

        $listos = [];
        foreach ($this->cursosDeSeccion() as $curso) {
            if ($curso->fecha_cierre) {
                continue;
            }
            $prog = app(ProgresoCursoService::class)->calcular($curso);
            if ($prog['porcentaje'] >= 100 && $prog['padron']->count() > 0) {
                $listos[] = $curso->getKey();
            }
        }

        $this->cursosListosMasivo = $listos;
        $this->cierreMasivo = true;
    }

    public function cancelarCierreMasivo(): void
    {
        $this->cierreMasivo = false;
        $this->cursosListosMasivo = [];
    }

    public function confirmarCierreMasivo(): void
    {
        $cerrados = 0;
        $pendientes = [];

        $listos = [];
        foreach ($this->cursosDeSeccion() as $curso) {
            if ($curso->fecha_cierre) {
                continue;
            }
            $prog = app(ProgresoCursoService::class)->calcular($curso);
            if ($prog['porcentaje'] >= 100 && $prog['padron']->count() > 0) {
                $listos[] = $curso->getKey();
            }
        }

        if (count($listos) !== count($this->cursosListosMasivo)) {
            Notification::make()
                ->warning()
                ->title('La lista de cursos listos cambió')
                ->body('Se revalidaron los cursos en el servidor antes de cerrarlos.')
                ->send();
        }

        foreach ($listos as $cursoId) {
            $curso = CursoProgramado::find($cursoId);
            if (! $curso) {
                continue;
            }
            try {
                app(CerrarCursoService::class)->cerrar($curso, Auth::user());
                $cerrados++;
            } catch (\Throwable $e) {
                $pendientes[] = $curso->curso?->nombre.': '.$e->getMessage();
            }
        }

        if ($cerrados > 0) {
            Notification::make()->success()->title("{$cerrados} curso(s) cerrado(s)")->send();
        }
        if (! empty($pendientes)) {
            Notification::make()->warning()->title('Cursos pendientes')->body(implode("\n", $pendientes))->send();
        }

        $this->cancelarCierreMasivo();
    }

    public function abrirDescargaActa(): void
    {
        if (! $this->seccionId) {
            return;
        }
        $this->modalActa = true;
    }

    public function cancelarDescargaActa(): void
    {
        $this->modalActa = false;
    }

    public function confirmarDescargaActa(): void
    {
        if (! $this->seccionId) {
            return;
        }

        $params = [
            'programa_id' => $this->programaId,
            'periodo_id' => $this->periodoId,
            'ciclo' => $this->cicloId,
            'seccion_id' => $this->seccionId,
            'acta_escuela' => $this->actaEscuela,
            'acta_codigo_modular' => $this->actaCodigoModular,
            'acta_rm_licenciamiento' => $this->actaRmLicenciamiento,
            'acta_direccion' => $this->actaDireccion,
            'acta_direccion_general' => $this->actaDireccionGeneral,
            'acta_rd_encargatura' => $this->actaRdEncargatura,
            'acta_modalidad' => $this->actaModalidad,
            'acta_turno' => $this->actaTurno,
        ];

        $this->modalActa = false;
        $this->redirect(route('exportaciones.acta', $params));
    }

    public function solicitarReapertura(int $cursoId): void
    {
        $curso = CursoProgramado::findOrFail($cursoId);
        try {
            app(ReaperturaCursoService::class)->solicitar($curso, Auth::user());
            Notification::make()->success()->title('Solicitud enviada')->send();
        } catch (\Throwable $e) {
            Notification::make()->danger()->title('No se pudo solicitar')->body($e->getMessage())->send();
        }
    }
}
