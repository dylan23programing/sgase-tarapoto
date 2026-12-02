<x-filament-panels::page>
    @php
        $usuario = auth()->user();
        $periodo = \App\Models\PeriodoAcademico::query()->where('activo', true)->first();
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-1">
            <p class="text-sm text-gray-500 dark:text-gray-400">Resumen de administración</p>
        </div>

        @if ($usuario?->esAdministrador())
            @php
                $solicitudesPendientesTotal = \App\Models\SolicitudReapertura::query()->where('estado', 'pendiente')->count();
                $solicitudesPendientesLista = \App\Models\SolicitudReapertura::query()
                    ->with(['cursoProgramado.curso', 'cursoProgramado.seccion.plan.programa', 'cursoProgramado.seccion.periodo', 'solicitadoPor'])
                    ->where('estado', 'pendiente')
                    ->orderBy('solicitado_at')
                    ->take(3)
                    ->get();

                $usuariosTotal = \App\Models\User::query()->count();
                $usuariosActivos = \App\Models\User::query()->where('is_active', true)->count();
                $usuariosInactivos = \App\Models\User::query()->where('is_active', false)->count();
                $adminsActivos = \App\Models\User::query()->whereHas('roles', fn ($q) => $q->where('name', \App\Enums\Rol::AdministradorDelSistema->value))->where('is_active', true)->count();
                $secretariosActivos = \App\Models\User::query()->whereHas('roles', fn ($q) => $q->where('name', \App\Enums\Rol::SecretarioAcademico->value))->where('is_active', true)->count();
                $docentesActivos = \App\Models\User::query()->whereHas('roles', fn ($q) => $q->where('name', \App\Enums\Rol::Docente->value))->where('is_active', true)->count();
                $passwordsTemporales = \App\Models\User::query()->where('must_change_password', true)->count();

                $intentos24h = (int) \App\Models\LoginAttempt::query()->where('last_attempt_at', '>=', now()->subDay())->sum('attempts');
                $bloqueos24h = \App\Models\LoginAttempt::query()->where('last_attempt_at', '>=', now()->subDay())->whereNotNull('locked_until')->where('locked_until', '>', now())->count();
                $mostrarAcceso = $intentos24h > 0 || $bloqueos24h > 0;

                $usuariosRecientes = \App\Models\User::query()->with('creadoPor')->latest('created_at')->take(5)->get();
                $solicitudesRecientes = \App\Models\SolicitudReapertura::query()
                    ->with(['cursoProgramado.curso', 'cursoProgramado.seccion.plan.programa', 'cursoProgramado.seccion.periodo', 'resueltoPor', 'solicitadoPor'])
                    ->whereIn('estado', ['aprobada', 'rechazada'])
                    ->latest('resuelto_at')
                    ->take(5)
                    ->get();
            @endphp

            @if ($adminsActivos <= 1)
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-100">
                    <span class="font-semibold">Recomendación:</span> solo queda {{ $adminsActivos }} administrador activo.
                    <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('create') }}" class="ml-1 font-medium underline hover:no-underline">Crear otro administrador</a>
                </div>
            @endif

            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Requieren tu atención</h2>
                    @if ($solicitudesPendientesTotal > 3)
                        <a href="{{ \App\Filament\Pages\SolicitudesReapertura::getUrl() }}" class="text-sm text-primary-600 hover:underline">Ver todas ({{ $solicitudesPendientesTotal }})</a>
                    @endif
                </div>
                @if ($solicitudesPendientesLista->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">No tienes solicitudes pendientes.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($solicitudesPendientesLista as $solicitudPendiente)
                            <li class="flex flex-col gap-2 rounded-lg border border-gray-100 p-3 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-1">
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $solicitudPendiente->cursoProgramado?->curso?->nombre ?? 'Curso' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $solicitudPendiente->cursoProgramado?->seccion?->plan?->programa?->nombre ?? 'Sin programa' }}
                                        · Sección {{ $solicitudPendiente->cursoProgramado?->seccion?->denominacion?->value ?? '' }}
                                        · {{ $solicitudPendiente->cursoProgramado?->seccion?->periodo?->identificador ?? 'Sin periodo' }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Solicitado por {{ $solicitudPendiente->solicitadoPor?->nombreCompleto() ?? 'Sistema' }}
                                        · {{ $solicitudPendiente->solicitado_at?->format('d/m/Y H:i') }}
                                    </p>
                                </div>
                                <a href="{{ \App\Filament\Pages\SolicitudesReapertura::getUrl() }}" class="inline-flex shrink-0 items-center rounded bg-primary-600 px-3 py-1 text-sm text-white hover:bg-primary-700">Revisar</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Cuentas (Sistema)</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $usuariosTotal }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Activas: {{ $usuariosActivos }} · Inactivas: {{ $usuariosInactivos }}</p>
                    <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl() }}" class="mt-3 inline-block text-sm text-primary-600 hover:underline">Gestionar cuentas</a>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Reaperturas pendientes</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $solicitudesPendientesTotal }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Todos los periodos</p>
                    @if ($solicitudesPendientesTotal > 0)
                        <a href="{{ \App\Filament\Pages\SolicitudesReapertura::getUrl() }}" class="mt-3 inline-block rounded bg-primary-600 px-3 py-1 text-sm text-white hover:bg-primary-700">Revisar {{ $solicitudesPendientesTotal }} solicitud(es)</a>
                    @endif
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Cambio de contraseña pendiente</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $passwordsTemporales }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Cuentas con contraseña temporal</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Cuentas por rol</h2>
                    <p class="text-xs text-gray-600 dark:text-gray-300">Administradores: {{ $adminsActivos }}</p>
                    <p class="text-xs text-gray-600 dark:text-gray-300">Secretarios: {{ $secretariosActivos }}</p>
                    <p class="text-xs text-gray-600 dark:text-gray-300">Docentes: {{ $docentesActivos }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('create') }}" class="rounded border border-gray-300 px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Crear usuario</a>
            </div>

            @if ($mostrarAcceso)
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Acceso (últimas 24 horas)</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">Cuentas bloqueadas: {{ $bloqueos24h }} · Intentos fallidos: {{ $intentos24h }}</p>
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Cuentas creadas recientemente</h2>
                        <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl() }}" class="text-sm text-primary-600 hover:underline">Ver todos</a>
                    </div>
                    @if ($usuariosRecientes->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">Sin registros.</p>
                    @else
                        <ul class="space-y-2 text-sm">
                            @foreach ($usuariosRecientes as $usuarioReciente)
                                <li class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2 last:border-0 last:pb-0 dark:border-gray-700">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $usuarioReciente->nombreCompleto() }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $usuarioReciente->getRoleNames()->first() ?? 'Sin rol' }} · {{ $usuarioReciente->username }}</p>
                                    </div>
                                    <div class="text-right text-xs text-gray-500 dark:text-gray-400">
                                        <p>{{ $usuarioReciente->created_at?->format('d/m/Y H:i') }}</p>
                                        <p>{{ $usuarioReciente->creadoPor?->nombreCompleto() ?? 'Sistema' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Solicitudes resueltas recientemente</h2>
                        <a href="{{ \App\Filament\Pages\SolicitudesReapertura::getUrl() }}" class="text-sm text-primary-600 hover:underline">Ver todas</a>
                    </div>
                    @if ($solicitudesRecientes->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">Sin solicitudes resueltas.</p>
                    @else
                        <ul class="space-y-2 text-sm">
                            @foreach ($solicitudesRecientes as $solicitudReciente)
                                <li class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2 last:border-0 last:pb-0 dark:border-gray-700">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">{{ $solicitudReciente->cursoProgramado?->curso?->nombre ?? 'Curso' }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $solicitudReciente->cursoProgramado?->seccion?->plan?->programa?->nombre ?? 'Sin programa' }}
                                            · Sección {{ $solicitudReciente->cursoProgramado?->seccion?->denominacion?->value ?? '' }}
                                            · {{ $solicitudReciente->cursoProgramado?->seccion?->periodo?->identificador ?? 'Sin periodo' }}
                                        </p>
                                        <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-medium {{ $solicitudReciente->estado === 'aprobada' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200' }}">
                                            {{ ucfirst($solicitudReciente->estado) }}
                                        </span>
                                    </div>
                                    <div class="text-right text-xs text-gray-500 dark:text-gray-400">
                                        <p>{{ $solicitudReciente->resuelto_at?->format('d/m/Y H:i') }}</p>
                                        <p>{{ $solicitudReciente->resueltoPor?->nombreCompleto() ?? 'Sistema' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif

        @if ($usuario?->esSecretarioAcademico())
            @php
                $cursosPendientes = collect();
                $cursosListos = collect();
                $seccionesCerradas = collect();
                $cursos = collect();
                if ($periodo) {
                    $cursos = \App\Models\CursoProgramado::query()
                        ->whereHas('seccion', fn ($q) => $q->where('periodo_academico_id', $periodo->getKey()))
                        ->with(['curso', 'seccion.plan.programa', 'competencias.criterios', 'docente.user'])
                        ->get();
                    foreach ($cursos as $curso) {
                        if ($curso->estaCerrado()) {
                            continue;
                        }
                        $padron = \App\Models\PadronSeccion::query()->where('seccion_id', $curso->seccion_id)->get();
                        $criterios = $curso->competencias->pluck('criterios')->flatten();
                        $calificaciones = \App\Models\CalificacionCriterio::query()
                            ->whereIn('padron_seccion_id', $padron->pluck('id'))
                            ->whereIn('criterio_evaluacion_id', $criterios->pluck('id'))
                            ->get()
                            ->keyBy(fn ($c) => $c->padron_seccion_id.'-'.$c->criterio_evaluacion_id);
                        $completo = true;
                        foreach ($padron as $estudiante) {
                            foreach ($criterios as $criterio) {
                                $registro = $calificaciones->get($estudiante->getKey().'-'.$criterio->getKey());
                                if ($registro === null || $registro->nivel === null) {
                                    $completo = false;
                                    break 2;
                                }
                            }
                        }
                        if ($completo && $criterios->isNotEmpty()) {
                            $cursosListos->push($curso);
                        } else {
                            $cursosPendientes->push($curso);
                        }
                    }
                    $secciones = \App\Models\Seccion::query()->where('periodo_academico_id', $periodo->getKey())->with('cursosProgramados')->get();
                    foreach ($secciones as $seccion) {
                        if ($seccion->cursosProgramados->isNotEmpty() && $seccion->cursosProgramados->every(fn ($c) => $c->fecha_cierre !== null)) {
                            $seccionesCerradas->push($seccion);
                        }
                    }
                }

                $totalCursosPeriodo = $cursos->count();
                $cursosCompletos = $cursos->filter(fn ($c) => $c->estaCerrado() || $this->progreso($c)['porcentaje'] >= 100)->count();
                $progresoGlobal = $totalCursosPeriodo > 0 ? (int) round(($cursosCompletos / $totalCursosPeriodo) * 100) : 0;

                $porPrograma = $cursos->groupBy(fn ($c) => $c->curso->plan?->programa?->nombre ?? 'Sin programa')->map(function ($grupo) {
                    $pend = 0; $listos = 0; $cerr = 0;
                    foreach ($grupo as $c) {
                        if ($c->estaCerrado()) {
                            $cerr++;
                        } else {
                            $prog = $this->progreso($c);
                            if ($prog['porcentaje'] >= 100 && $prog['padron']->count() > 0) {
                                $listos++;
                            } else {
                                $pend++;
                            }
                        }
                    }
                    return ['pendientes' => $pend, 'listos' => $listos, 'cerrados' => $cerr, 'total' => $grupo->count()];
                });

                $cursosSinIniciar = $cursos->filter(fn ($c) => ! $c->estaCerrado() && ! $c->tieneCalificacionesVigentes() && $c->primera_calificacion_at === null);
            @endphp
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Calificaciones pendientes</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $cursosPendientes->count() }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Cursos que aún no están completos</p>
                </div>
                <a href="{{ \App\Filament\Pages\RevisionCierre::getUrl() }}" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm transition hover:border-primary-300 hover:shadow dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Listos para cierre</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $cursosListos->count() }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Revisar y cerrar cursos completos</p>
                </a>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Secciones cerradas</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $seccionesCerradas->count() }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Periodo actual</p>
                </div>
            </div>

            @if ($cursosListos->isNotEmpty())
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Cursos listos para cierre</h2>
                        <a href="{{ \App\Filament\Pages\RevisionCierre::getUrl() }}" class="text-sm text-primary-600 hover:underline">Ver todos</a>
                    </div>
                    <ul class="space-y-2 text-sm">
                        @foreach ($cursosListos->take(5) as $cursoListo)
                            <li class="flex items-center justify-between gap-2 border-b border-gray-100 pb-2 last:border-0 last:pb-0 dark:border-gray-700">
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $cursoListo->curso?->nombre ?? 'Curso' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $cursoListo->seccion?->plan?->programa?->nombre ?? 'Sin programa' }}
                                        · Sección {{ $cursoListo->seccion?->denominacion?->value ?? '' }}
                                    </p>
                                </div>
                                <a href="{{ \App\Filament\Pages\RevisionCierre::getUrl() }}" class="shrink-0 rounded bg-primary-600 px-3 py-1 text-xs text-white hover:bg-primary-700">Revisar</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-1 flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
                    <span class="font-medium">Progreso global del periodo</span>
                    <span>{{ $cursosCompletos }}/{{ $totalCursosPeriodo }} ({{ $progresoGlobal }}%)</span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuenow="{{ $progresoGlobal }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full bg-primary-600" style="width: {{ $progresoGlobal }}%"></div>
                </div>
            </div>

            @if ($porPrograma->isNotEmpty())
                <div>
                    <h2 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">Desglose por programa</h2>
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($porPrograma as $programa => $stats)
                            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                <h3 class="mb-2 text-base font-semibold text-gray-900 dark:text-white">{{ $programa }}</h3>
                                <p class="text-sm text-gray-600 dark:text-gray-300">Pendientes: {{ $stats['pendientes'] }} · Listos: {{ $stats['listos'] }} · Cerrados: {{ $stats['cerrados'] }}</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Total: {{ $stats['total'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        @endif
        @if ($usuario?->esDocente() && $usuario->docente)
            @php
                $cursos = \App\Models\CursoProgramado::query()
                    ->where('docente_id', $usuario->docente->getKey())
                    ->with(['curso.plan.programa', 'seccion.periodo', 'competencias.criterios'])
                    ->get();

                $cursosActivos = $periodo
                    ? $cursos->filter(fn ($c) => $c->seccion?->periodo?->is($periodo))
                    : collect();

                $totalCursos = $cursosActivos->count();
                $totalEstudiantes = 0;
                $cursosCerrados = 0;
                $cursosSinIniciar = 0;
                foreach ($cursosActivos as $cursoKpi) {
                    $totalEstudiantes += \App\Models\PadronSeccion::query()->where('seccion_id', $cursoKpi->seccion_id)->count();
                    if ($cursoKpi->estaCerrado()) {
                        $cursosCerrados++;
                    } elseif (! $cursoKpi->tieneCalificacionesVigentes()) {
                        $cursosSinIniciar++;
                    }
                }

                $periodosConCursos = $cursos->map(fn ($c) => $c->seccion?->periodo)->filter()->unique('id')->values();
                $periodosOrdenados = $periodosConCursos->sort(function ($a, $b) use ($periodo) {
                    $aActivo = $periodo !== null && $a->is($periodo);
                    $bActivo = $periodo !== null && $b->is($periodo);
                    if ($aActivo !== $bActivo) {
                        return $aActivo ? -1 : 1;
                    }

                    return strcmp((string) $b->identificador, (string) $a->identificador);
                });
            @endphp
            <div class="grid gap-4 md:grid-cols-4 mb-4">
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Cursos asignados</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $totalCursos }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Estudiantes</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $totalEstudiantes }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Sin iniciar</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $cursosSinIniciar }}</p>
                </div>
                <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-1 text-sm font-medium text-gray-500 dark:text-gray-400">Cerrados</h2>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ $cursosCerrados }}</p>
                </div>
            </div>
            @forelse ($periodosOrdenados as $periodoItem)
                @php
                    $esActivo = $periodo !== null && $periodoItem->is($periodo);
                    $cursosPeriodo = $cursos->filter(fn ($c) => $c->seccion?->periodo?->is($periodoItem));
                @endphp
                <details {{ $esActivo ? 'open' : '' }} class="rounded-lg border p-4 shadow-sm mb-4 {{ $esActivo ? 'border-primary-300 bg-primary-50/40 dark:border-primary-700 dark:bg-primary-900/10' : 'border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800' }}">
                    <summary class="cursor-pointer text-lg font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                        {{ $periodoItem->identificador }}
                        @if ($esActivo)
                            <span class="rounded-full bg-primary-100 px-2 py-0.5 text-xs font-medium text-primary-700 dark:bg-primary-900 dark:text-primary-200">Periodo activo</span>
                        @endif
                        <span class="text-sm font-normal text-gray-500 dark:text-gray-400">({{ $cursosPeriodo->count() }})</span>
                    </summary>
                    <div class="mt-4 space-y-4">
                        @foreach ($cursosPeriodo->groupBy(fn ($c) => $c->curso->plan?->programa?->nombre ?? 'Sin programa') as $programa => $grupo)
                            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                <h3 class="mb-3 text-base font-semibold text-gray-900 dark:text-white">{{ $programa }} ({{ $grupo->count() }})</h3>
                                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($grupo as $curso)
                                        @php
                                            $progreso = $this->progreso($curso);
                                            $padron = $progreso['padron'];
                                            $completos = $progreso['completos'];
                                            $porcentaje = $progreso['porcentaje'];
                                            $estado = $progreso['estado'];
                                            $colorBarra = $porcentaje >= 100 ? 'bg-green-500' : ($porcentaje >= 30 ? 'bg-amber-500' : 'bg-gray-400');
                                            $colorEstado = match ($estado) {
                                                'Cerrado' => 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
                                                'Sin iniciar' => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-200',
                                                'Completo' => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200',
                                                default => 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-200',
                                            };
                                        @endphp
                                        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                                            <div class="mb-2 flex items-start justify-between gap-2">
                                                <h4 class="text-base font-semibold text-gray-900 dark:text-white">{{ $curso->curso->nombre }}</h4>
                                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $colorEstado }}">{{ $estado }}</span>
                                            </div>
                                            <p class="mb-1 text-sm text-gray-500 dark:text-gray-400">{{ $curso->curso->plan?->programa?->nombre }} · Ciclo {{ $curso->curso->cicloEnRomano() }}</p>
                                            <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">Sección {{ $curso->seccion->denominacion->value ?? '' }}</p>
                                            <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                                <span>Progreso</span>
                                                <span>{{ $completos }}/{{ $padron->count() }} ({{ $porcentaje }}%)</span>
                                            </div>
                                            <div class="mb-3 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progreso del curso">
                                                <div class="h-full {{ $colorBarra }}" style="width: {{ $porcentaje }}%"></div>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                @if (! $curso->tieneCalificacionesVigentes() && $curso->primera_calificacion_at === null)
                                                    <a href="{{ \App\Filament\Pages\MisCursos::getUrl() }}" class="rounded bg-primary-600 px-3 py-1 text-sm text-white hover:bg-primary-700">Configurar</a>
                                                @elseif (! $curso->estaCerrado())
                                                    <a href="{{ \App\Filament\Pages\RegistrarCalificaciones::getUrl(['cursoId' => $curso->getKey()]) }}" class="rounded bg-primary-600 px-3 py-1 text-sm text-white hover:bg-primary-700">Registrar notas</a>
                                                @else
                                                    <a href="{{ \App\Filament\Pages\RegistrarCalificaciones::getUrl(['cursoId' => $curso->getKey()]) }}" class="rounded border border-gray-300 px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Consultar notas</a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </details>
            @empty
                <div class="rounded-lg border border-dashed border-gray-300 p-8 text-center text-gray-500 dark:border-gray-600 dark:text-gray-400">
                    No tiene cursos asignados.
                </div>
            @endforelse
            <div class="flex flex-wrap gap-2">
                <a href="{{ \App\Filament\Pages\MisCursos::getUrl() }}" class="rounded bg-primary-600 px-3 py-1 text-sm text-white hover:bg-primary-700">Mis cursos</a>
            </div>
        @endif
    </div>
</x-filament-panels::page>