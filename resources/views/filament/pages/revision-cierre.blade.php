<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-bold">Filtros de revisión</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="filtro-programa" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Programa</label>
                    <select id="filtro-programa" wire:model.live="programaId" class="w-full rounded border border-gray-300 px-2 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800" aria-label="Programa">
                        <option value="">Seleccione programa</option>
                        @foreach ($this->programas() as $p)
                            <option value="{{ $p->getKey() }}">{{ $p->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-periodo" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Periodo</label>
                    <select id="filtro-periodo" wire:model.live="periodoId" class="w-full rounded border border-gray-300 px-2 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800" aria-label="Periodo">
                        <option value="">Seleccione periodo</option>
                        @foreach ($this->periodos() as $p)
                            <option value="{{ $p->getKey() }}">{{ $p->identificador }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-ciclo" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Ciclo</label>
                    <select id="filtro-ciclo" wire:model.live="cicloId" class="w-full rounded border border-gray-300 px-2 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800" aria-label="Ciclo">
                        <option value="">Seleccione ciclo</option>
                        @foreach (\App\Enums\Ciclo::opciones() as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-seccion" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Sección</label>
                    @if ($programaId && $periodoId && $cicloId)
                        <select id="filtro-seccion" wire:model.live="seccionId" class="w-full rounded border border-gray-300 px-2 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800" aria-label="Sección">
                            <option value="">Seleccione sección</option>
                            @foreach ($this->seccionesDisponibles() as $s)
                                <option value="{{ $s->getKey() }}">{{ $s->denominacion->value }}</option>
                            @endforeach
                        </select>
                    @else
                        <select id="filtro-seccion" disabled class="w-full rounded border border-gray-200 bg-gray-100 px-2 py-2 text-sm text-gray-400 dark:border-gray-700 dark:bg-gray-800" aria-label="Sección">
                            <option>Seleccione programa, periodo y ciclo</option>
                        </select>
                    @endif
                </div>
            </div>

            @php
                $programaSel = $programaId ? \App\Models\ProgramaEstudio::find($programaId) : null;
                $periodoSel = $periodoId ? \App\Models\PeriodoAcademico::find($periodoId) : null;
                $cicloSel = $cicloId ? (\App\Enums\Ciclo::opciones()[$cicloId] ?? null) : null;
                $seccionSel = $seccionId ? \App\Models\Seccion::find($seccionId) : null;
            @endphp
            @if ($programaSel || $periodoSel || $cicloSel || $seccionSel)
                <div class="mt-3 rounded-md border border-gray-200 bg-gray-50 p-3 text-sm dark:border-gray-700 dark:bg-gray-800">
                    <span class="font-semibold text-gray-700 dark:text-gray-200">Contexto seleccionado:</span>
                    <span class="text-gray-600 dark:text-gray-300">
                        {{ $programaSel?->nombre ?? 'Programa pendiente' }}
                        · {{ $periodoSel?->identificador ?? 'Periodo pendiente' }}
                        · {{ $cicloSel ? 'Ciclo '.$cicloSel : 'Ciclo pendiente' }}
                        · {{ $seccionSel ? $seccionSel->denominacion->value.' · '.$seccionSel->plan?->nombre : 'Sección pendiente' }}
                    </span>
                </div>
            @endif
        </section>

        @if ($seccionId)
            @php
                $seccion = \App\Models\Seccion::find($seccionId);
                $cursos = $this->cursosDeSeccion();
                $resumen = app(\App\Services\Academico\CalcularResumenSemestralService::class)->calcular($seccion);
                $motivo = app(\App\Services\Exportaciones\ExportacionService::class)->validarCierres($seccion);

                $totalCursos = $cursos->count();
                $cerradosCount = $cursos->filter(fn ($c) => (bool) $c->fecha_cierre)->count();
                $listosCount = 0;
                $pendientesCount = 0;
                foreach ($cursos as $c) {
                    if ($c->fecha_cierre) {
                        continue;
                    }
                    $p = $this->progreso($c);
                    if ($p['porcentaje'] >= 100 && $p['padron']->count() > 0) {
                        $listosCount++;
                    } else {
                        $pendientesCount++;
                    }
                }
                $todosCerrados = $totalCursos > 0 && $cerradosCount === $totalCursos;
            @endphp

            <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="mb-3 text-base font-bold">Resumen de cierre</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Cursos cerrados</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $cerradosCount }} / {{ $totalCursos }}</p>
                    </div>
                    <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Listos para cerrar</p>
                        <p class="mt-1 text-2xl font-bold text-green-700 dark:text-green-300">{{ $listosCount }}</p>
                    </div>
                    <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Con pendientes</p>
                        <p class="mt-1 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ $pendientesCount }}</p>
                    </div>
                    <div class="rounded-md border {{ $todosCerrados ? 'border-green-300 bg-green-50 dark:border-green-700 dark:bg-green-950' : 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800' }} p-3">
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Estado del acta</p>
                        @if ($todosCerrados && ! $motivo)
                            <p class="mt-1 text-lg font-bold text-green-700 dark:text-green-300">Acta lista</p>
                            <button type="button" wire:click="abrirDescargaActa" class="mt-2 inline-block rounded bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                Descargar acta
                            </button>
                        @else
                            <p class="mt-1 text-sm font-medium text-red-600 dark:text-red-300">Generación pendiente</p>
                            @if ($motivo)
                                <p class="mt-1 text-xs text-red-600 dark:text-red-300">{{ $motivo }}</p>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    @if ($listosCount > 0)
                        <button wire:click="abrirCierreMasivo" class="rounded bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500">
                            Cerrar todos los cursos listos ({{ $listosCount }})
                        </button>
                    @else
                        <button type="button" disabled class="cursor-not-allowed rounded bg-gray-300 px-3 py-1.5 text-sm font-medium text-gray-500 opacity-60 dark:bg-gray-700 dark:text-gray-400">
                            Cerrar todos los cursos listos (0)
                        </button>
                    @endif
                </div>
            </section>

            <section class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Curso</th>
                                <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Docente</th>
                                <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Progreso</th>
                                <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Estado</th>
                                <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($cursos as $curso)
                                @php $prog = $this->progreso($curso); @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                    <td class="p-3 font-medium text-gray-900 dark:text-gray-100">{{ $curso->curso->nombre }}</td>
                                    <td class="p-3 text-gray-700 dark:text-gray-300">{{ $curso->docente?->nombreCompleto() ?? 'Sin docente' }}</td>
                                    <td class="p-3">
                                        <div class="text-xs text-gray-600 dark:text-gray-300">{{ $prog['completos'] }}/{{ $prog['padron']->count() }} ({{ $prog['porcentaje'] }}%)</div>
                                        <div class="mt-1 h-2 w-32 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuenow="{{ $prog['porcentaje'] }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="h-2 rounded-full bg-primary-600" style="width: {{ $prog['porcentaje'] }}%"></div>
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        @if ($curso->fecha_cierre)
                                            <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900 dark:text-green-200">Cerrado</span>
                                        @elseif ($prog['estado'] === 'Completo')
                                            <span class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-700 dark:bg-blue-900 dark:text-blue-200">Completo</span>
                                        @elseif ($prog['estado'] === 'En progreso')
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-900 dark:text-amber-200">En progreso</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">Sin iniciar</span>
                                        @endif
                                    </td>
                                    <td class="p-3">
                                        @if (! $curso->fecha_cierre)
                                            <button wire:click="abrirCierre({{ $curso->getKey() }})" @disabled($prog['porcentaje'] < 100 || $prog['padron']->count() === 0) class="rounded bg-red-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:cursor-not-allowed disabled:opacity-50">
                                                Cerrar curso
                                            </button>
                                        @else
                                            @php
                                                $ultimaSolicitud = $curso->solicitudesReapertura->sortByDesc('solicitado_at')->first();
                                                $puedeSolicitar = auth()->user()?->can('solicitarReapertura', $curso) ?? false;
                                            @endphp
                                            @if ($ultimaSolicitud && $ultimaSolicitud->estado === 'pendiente')
                                                <span class="inline-flex rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-700 dark:bg-yellow-900 dark:text-yellow-200">Reapertura pendiente</span>
                                            @elseif ($ultimaSolicitud && $ultimaSolicitud->estado === 'rechazada')
                                                <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900 dark:text-red-200">Reapertura rechazada</span>
                                                @if ($puedeSolicitar)
                                                    <button wire:click="solicitarReapertura({{ $curso->getKey() }})" class="ml-2 rounded border border-amber-300 bg-white px-2.5 py-1 text-xs font-medium text-amber-700 hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:border-amber-700 dark:bg-gray-900 dark:text-amber-300 dark:hover:bg-gray-800">
                                                        Solicitar reapertura
                                                    </button>
                                                @endif
                                            @else
                                                @if ($ultimaSolicitud && $ultimaSolicitud->estado === 'aprobada')
                                                    <span class="mb-1 inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900 dark:text-green-200">Reabierto anteriormente</span>
                                                @endif
                                                @if ($puedeSolicitar)
                                                    <button wire:click="solicitarReapertura({{ $curso->getKey() }})" class="rounded border border-amber-300 bg-white px-2.5 py-1 text-xs font-medium text-amber-700 hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-500 dark:border-amber-700 dark:bg-gray-900 dark:text-amber-300 dark:hover:bg-gray-800">
                                                        Solicitar reapertura
                                                    </button>
                                                @else
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">Sin permiso</span>
                                                @endif
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if (! $resumen['pendiente'])
                <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="mb-3 text-base font-bold">Resumen semestral</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-800">
                                <tr>
                                    <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Estudiante</th>
                                    <th scope="col" class="border-b border-gray-200 p-3 text-center font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Puntaje</th>
                                    <th scope="col" class="border-b border-gray-200 p-3 text-center font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Promedio</th>
                                    <th scope="col" class="border-b border-gray-200 p-3 text-center font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Condición</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($resumen['estudiantes'] as $e)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                        <td class="p-3 text-gray-900 dark:text-gray-100">{{ $e['estudiante'] }}</td>
                                        <td class="p-3 text-center text-gray-700 dark:text-gray-300">{{ $e['puntaje_semestral'] }}</td>
                                        <td class="p-3 text-center text-gray-700 dark:text-gray-300">{{ number_format($e['promedio'], 3) }}</td>
                                        <td class="p-3 text-center text-gray-700 dark:text-gray-300">{{ $e['condicion'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        Puntaje = nota × créditos del curso. Promedio = puntaje semestral ÷ créditos del semestre (3 decimales). Condición según créditos aprobados: Promovido (100%), Recuperación (más del 75%), Repitencia (75% o menos).
                    </p>
                </section>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">Resumen semestral pendiente.</p>
                @php
                    $cursosAbiertos = $cursos->filter(fn ($c) => ! $c->fecha_cierre);
                @endphp
                @if ($cursosAbiertos->isNotEmpty())
                    <p class="mt-1 text-sm text-red-600 dark:text-red-300">Cursos aún abiertos: {{ $cursosAbiertos->pluck('curso.nombre')->implode(', ') }}</p>
                @endif
            @endif
        @endif

        <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-bold">Boleta individual</h2>
            <div class="flex flex-wrap items-end gap-4">
                <div class="min-w-[260px] flex-1">
                    <label for="buscar-estudiante" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Buscar estudiante</label>
                    <input id="buscar-estudiante" type="text" placeholder="Nombre o DNI..." class="mb-2 w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800" oninput="filtrarEstudiantes()">
                    <label for="filtro-estudiante" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Estudiante</label>
                    @if ($seccionId)
                        <select id="filtro-estudiante" wire:model.live="estudianteId" class="w-full rounded border border-gray-300 px-2 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800" aria-label="Estudiante">
                            <option value="">Seleccione estudiante</option>
                            @foreach (\App\Models\PadronSeccion::where('seccion_id', $seccionId)->with('estudiante')->get()->sortBy(fn ($p) => [$p->estudiante?->apellido_paterno, $p->estudiante?->apellido_materno, $p->estudiante?->nombres]) as $p)
                                @if ($p->estudiante)
                                    <option value="{{ $p->estudiante->getKey() }}" data-nombre="{{ $p->estudiante->nombreCompleto() }}" data-dni="{{ $p->estudiante->dni }}">{{ $p->estudiante->nombreCompleto() }}</option>
                                @endif
                            @endforeach
                        </select>
                    @else
                        <select id="filtro-estudiante" disabled class="w-full rounded border border-gray-200 bg-gray-100 px-2 py-2 text-sm text-gray-400 dark:border-gray-700 dark:bg-gray-800" aria-label="Estudiante">
                            <option>Seleccione una sección primero</option>
                        </select>
                    @endif
                </div>
            </div>
            @if ($estudianteId && $periodoId)
                @php
                    $padron = \App\Models\PadronSeccion::where('estudiante_id', $estudianteId)->where('periodo_academico_id', $periodoId)->first();
                    $motivoBoleta = $padron ? app(\App\Services\Exportaciones\ExportacionService::class)->validarCierres($padron->seccion) : 'El estudiante no pertenece al padrón del periodo.';
                @endphp
                @if ($motivoBoleta)
                    <p class="mt-3 text-sm text-red-600 dark:text-red-300">Generación pendiente: {{ $motivoBoleta }}</p>
                @else
                    <div class="mt-3 rounded-md border border-green-200 bg-green-50 p-3 text-sm dark:border-green-700 dark:bg-green-950">
                        <p class="font-medium text-green-700 dark:text-green-300">Estudiante seleccionado: {{ $padron->estudiante?->nombreCompleto() }}</p>
                        <a href="{{ route('exportaciones.boleta', ['estudiante_id' => $estudianteId, 'periodo_id' => $periodoId]) }}" class="mt-2 inline-block rounded bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            Descargar boleta
                        </a>
                    </div>
                @endif
            @endif
        </section>
    </div>

    @if ($cursoACerrarId)
        @php $cursoACerrar = \App\Models\CursoProgramado::with(['curso','competencias.criterios'])->find($cursoACerrarId); @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="w-full max-w-lg rounded-lg bg-white p-6 dark:bg-gray-900">
                <h3 class="mb-2 text-lg font-bold">Cerrar curso</h3>
                <p class="mb-2 text-sm">¿Cerrar <strong>{{ $cursoACerrar?->curso?->nombre }}</strong>? No se podrán registrar más notas.</p>
                @if (! empty($pendientesCierre))
                    <div class="mb-3 max-h-40 overflow-y-auto rounded border border-red-200 bg-red-50 p-2 text-sm text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
                        <p class="font-semibold">Pendientes:</p>
                        <ul class="list-disc pl-4">
                            @foreach ($pendientesCierre as $p)
                                <li>{{ $p }}</li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="mb-3 text-sm text-green-600">Todos los criterios están calificados.</p>
                @endif
                <div class="flex justify-end gap-2">
                    <button wire:click="cancelarCierre" class="rounded border px-3 py-1 text-sm dark:border-gray-600">Cancelar</button>
                    <button wire:click="confirmarCierre" @disabled(! empty($pendientesCierre)) class="rounded bg-red-600 px-3 py-1 text-sm text-white hover:bg-red-700 disabled:opacity-50">Cerrar curso</button>
                </div>
            </div>
        </div>
    @endif

    @if ($cierreMasivo)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="w-full max-w-lg rounded-lg bg-white p-6 dark:bg-gray-900">
                <h3 class="mb-2 text-lg font-bold">Cerrar todos los cursos listos</h3>
                <p class="mb-3 text-sm">Se cerrarán {{ count($cursosListosMasivo) }} curso(s) completos. ¿Continuar?</p>
                <div class="flex justify-end gap-2">
                    <button wire:click="cancelarCierreMasivo" class="rounded border px-3 py-1 text-sm dark:border-gray-600">Cancelar</button>
                    <button wire:click="confirmarCierreMasivo" class="rounded bg-red-600 px-3 py-1 text-sm text-white hover:bg-red-700">Cerrar todos</button>
                </div>
            </div>
        </div>
    @endif
    <script>
        function filtrarEstudiantes() {
            const q = (document.getElementById('buscar-estudiante')?.value || '').toLowerCase();
            const select = document.getElementById('filtro-estudiante');
            if (!select) return;
            Array.from(select.options).forEach(option => {
                if (option.value === '') { option.hidden = false; return; }
                const nombre = (option.dataset.nombre || option.textContent || '').toLowerCase();
                const dni = (option.dataset.dni || '').toLowerCase();
                option.hidden = q !== '' && !nombre.includes(q) && !dni.includes(q);
            });
        }
    </script>
    @if ($modalActa)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="w-full max-w-2xl rounded-lg bg-white p-6 dark:bg-gray-900">
                <h3 class="mb-4 text-lg font-bold">Datos del acta</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Nombre de la escuela</label>
                        <input type="text" wire:model="actaEscuela" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Código modular</label>
                        <input type="text" wire:model="actaCodigoModular" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">R.M. de Licenciamiento / R.D. Revalidación</label>
                        <input type="text" wire:model="actaRmLicenciamiento" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Dirección</label>
                        <input type="text" wire:model="actaDireccion" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Dirección General</label>
                        <input type="text" wire:model="actaDireccionGeneral" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">R.D. de Encargatura</label>
                        <input type="text" wire:model="actaRdEncargatura" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Modalidad</label>
                        <input type="text" wire:model="actaModalidad" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Turno</label>
                        <input type="text" wire:model="actaTurno" class="w-full rounded border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-800">
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button wire:click="cancelarDescargaActa" class="rounded border px-3 py-1 text-sm dark:border-gray-600">Cancelar</button>
                    <button wire:click="confirmarDescargaActa" class="rounded bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700">Generar acta</button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>