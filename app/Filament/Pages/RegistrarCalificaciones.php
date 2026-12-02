<?php

namespace App\Filament\Pages;

use App\Models\CalificacionCriterio;
use App\Models\CursoProgramado;
use App\Models\PadronSeccion;
use App\Services\Academico\CalcularCalificacionesService;
use App\Services\Academico\RegistrarCalificacionesService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;

class RegistrarCalificaciones extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Registrar calificaciones';

    protected string $view = 'filament.pages.registrar-calificaciones';

    #[Url]
    public ?int $cursoId = null;

    public bool $soloLectura = false;

    public ?CursoProgramado $curso = null;

    /** @var array<int, array<int, string|null>> */
    public array $niveles = [];

    /** @var array<int, array<int, string|null>> */
    public array $originales = [];

    /** @var array<int, array{id: int, nombre: string}> */
    public array $padron = [];

    /** @var array<int, int> */
    public array $seleccionados = [];

    /** @var array<int, array<string, mixed>> */
    protected array $resultadosCache = [];

    public function mount(): void
    {
        if ($this->cursoId === null) {
            return;
        }

        $this->curso = CursoProgramado::query()
            ->with(['curso', 'seccion.periodo', 'competencias.criterios'])
            ->find($this->cursoId);

        if ($this->curso === null) {
            return;
        }

        Gate::authorize('verCalificaciones', $this->curso);

        $usuario = Auth::user();
        $this->soloLectura = ! $usuario?->can('registrarCalificaciones', $this->curso)
            || $this->curso->estaCerrado()
            || ! ($this->curso->seccion->periodo->activo ?? false);

        $this->cargar();
    }

    public function cargar(): void
    {
        if ($this->curso === null) {
            return;
        }

        $padron = PadronSeccion::query()
            ->where('seccion_id', $this->curso->seccion_id)
            ->with('estudiante')
            ->orderBy('estudiante_id')
            ->get();

        // orden alfabético por nombre completo del estudiante
        $padron = $padron->sortBy(fn ($p) => $p->estudiante?->nombreCompleto() ?? '')->values();

        $this->padron = $padron->map(fn ($p) => [
            'id' => $p->getKey(),
            'nombre' => $p->estudiante?->nombreCompleto() ?? '',
            'dni' => $p->estudiante?->dni ?? '',
        ])->all();

        $calificaciones = CalificacionCriterio::query()
            ->whereIn('padron_seccion_id', $padron->pluck('id'))
            ->get()
            ->keyBy(fn ($c) => $c->padron_seccion_id.'-'.$c->criterio_evaluacion_id);

        foreach ($padron as $p) {
            foreach ($this->curso->competencias as $competencia) {
                foreach ($competencia->criterios as $criterio) {
                    $clave = $p->getKey().'-'.$criterio->getKey();
                    $nivel = $calificaciones->get($clave)?->nivel;
                    $this->niveles[$p->getKey()][$criterio->getKey()] = $nivel;
                    $this->originales[$p->getKey()][$criterio->getKey()] = $nivel;
                }
            }
        }

        $this->resultadosCache = [];
    }

    public function guardar(): void
    {
        if ($this->curso === null || $this->soloLectura) {
            return;
        }

        $usuario = Auth::user();

        if (! $usuario?->can('registrarCalificaciones', $this->curso)) {
            Notification::make()->danger()->title('No se pudo guardar')->body('No tiene permiso para registrar calificaciones en este curso.')->send();

            return;
        }

        if ($this->curso->estaCerrado() || ! ($this->curso->seccion->periodo->activo ?? false)) {
            $this->soloLectura = true;
            Notification::make()->danger()->title('No se pudo guardar')->body('El curso está cerrado o el periodo no está activo.')->send();

            return;
        }

        $celdas = [];
        foreach ($this->niveles as $padronId => $criterios) {
            foreach ($criterios as $criterioId => $nivel) {
                if (($this->originales[$padronId][$criterioId] ?? null) === $nivel) {
                    continue;
                }
                $celdas[] = [
                    'padron_id' => (int) $padronId,
                    'criterio_id' => (int) $criterioId,
                    'nivel' => $nivel === '' ? null : $nivel,
                ];
            }
        }

        if ($celdas === []) {
            Notification::make()->title('Sin cambios')->send();

            return;
        }

        try {
            app(RegistrarCalificacionesService::class)->registrar($this->curso, $celdas, Auth::user());
            $this->cargar();
            Notification::make()->success()->title('Avances guardados')->send();
        } catch (\Throwable $e) {
            Notification::make()->danger()->title('No se pudo guardar')->body($e->getMessage())->send();
        }
    }

    public function hayCambios(): bool
    {
        foreach ($this->niveles as $padronId => $criterios) {
            foreach ($criterios as $criterioId => $nivel) {
                if (($this->originales[$padronId][$criterioId] ?? null) !== $nivel) {
                    return true;
                }
            }
        }

        return false;
    }

    public function rellenarFila(int $padronId, ?string $nivel): void
    {
        if ($this->curso === null || $this->soloLectura) {
            return;
        }

        $nivel = $nivel === '' ? null : $nivel;

        foreach ($this->curso->competencias as $competencia) {
            foreach ($competencia->criterios as $criterio) {
                $this->niveles[$padronId][$criterio->getKey()] = $nivel;
            }
        }

        $this->resultadosCache = [];
    }

    public function rellenarColumna(int $criterioId, ?string $nivel): void
    {
        if ($this->curso === null || $this->soloLectura) {
            return;
        }

        $nivel = $nivel === '' ? null : $nivel;

        foreach ($this->niveles as $padronId => $criterios) {
            $this->niveles[$padronId][$criterioId] = $nivel;
        }

        $this->resultadosCache = [];
    }

    public function aplicarASeleccionados(?string $nivel): void
    {
        if ($this->curso === null || $this->soloLectura) {
            return;
        }

        $nivel = $nivel === '' ? null : $nivel;

        foreach ($this->seleccionados as $padronId) {
            foreach ($this->curso->competencias as $competencia) {
                foreach ($competencia->criterios as $criterio) {
                    $this->niveles[$padronId][$criterio->getKey()] = $nivel;
                }
            }
        }

        $this->resultadosCache = [];
    }

    public function seleccionarTodos(): void
    {
        $this->seleccionados = array_column($this->padron, 'id');
    }

    public function limpiarSeleccion(): void
    {
        $this->seleccionados = [];
    }

    public function estudiantesCompletos(): int
    {
        if ($this->curso === null) {
            return 0;
        }

        $completos = 0;
        foreach ($this->niveles as $padronId => $criterios) {
            $todos = true;
            foreach ($criterios as $nivel) {
                if ($nivel === null || $nivel === '') {
                    $todos = false;
                    break;
                }
            }
            if ($todos && $criterios !== []) {
                $completos++;
            }
        }

        return $completos;
    }

    public function resultado(int $padronId): array
    {
        if ($this->curso === null) {
            return ['completo' => false];
        }

        if (isset($this->resultadosCache[$padronId])) {
            return $this->resultadosCache[$padronId];
        }

        $nivelesPorCriterio = [];
        foreach ($this->niveles[$padronId] ?? [] as $criterioId => $nivel) {
            $nivelesPorCriterio[$criterioId] = $nivel;
        }

        $resultado = app(CalcularCalificacionesService::class)->calcular(
            $this->curso,
            $nivelesPorCriterio,
            $this->curso->competencias,
        );

        $this->resultadosCache[$padronId] = $resultado;

        return $resultado;
    }
}
