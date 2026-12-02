<x-filament-panels::page>
    @if (! $curso)
        <div class="rounded-lg border border-gray-200 bg-white p-6 text-center dark:border-gray-700 dark:bg-gray-900">
            <p class="text-gray-600 dark:text-gray-300">Seleccione un curso para registrar calificaciones.</p>
            <a href="{{ \App\Filament\Pages\MisCursos::getUrl() }}" class="mt-3 inline-block rounded bg-primary-600 px-4 py-2 text-sm text-white hover:bg-primary-700">Ir a Mis cursos</a>
        </div>
    @elseif ($curso->competencias->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-6 text-center dark:border-gray-700 dark:bg-gray-900">
            <p class="text-gray-600 dark:text-gray-300">Este curso aún no tiene configuración de evaluación.</p>
            <a href="{{ \App\Filament\Pages\MisCursos::getUrl() }}" class="mt-3 inline-block rounded bg-primary-600 px-4 py-2 text-sm text-white hover:bg-primary-700">Configurar en Mis cursos</a>
        </div>
    @elseif (empty($padron))
        <div class="rounded-lg border border-gray-200 bg-white p-6 text-center dark:border-gray-700 dark:bg-gray-900">
            <p class="text-gray-600 dark:text-gray-300">No hay estudiantes en el padrón de esta sección.</p>
        </div>
    @else
        {{-- Contexto del registro --}}
        <div class="mb-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1 text-sm">
                    <div><span class="font-semibold">Curso:</span> {{ $curso->curso?->nombre ?? '—' }}</div>
                    <div><span class="font-semibold">Programa:</span> {{ $curso->seccion?->plan?->programa?->nombre ?? '—' }}</div>
                    <div class="flex flex-wrap gap-4">
                        <span><span class="font-semibold">Ciclo:</span> {{ $curso->seccion?->cicloEnRomano() ?? $curso->seccion?->ciclo }}</span>
                        <span><span class="font-semibold">Sección:</span> {{ $curso->seccion?->denominacion?->value ?? '—' }}</span>
                        <span><span class="font-semibold">Periodo:</span> {{ $curso->seccion?->periodo?->identificador ?? $curso->seccion?->periodo?->nombre ?? '—' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <span><span class="font-semibold">Curso:</span> {{ $curso->estaCerrado() ? 'Cerrado' : 'Abierto' }}</span>
                        <span><span class="font-semibold">Periodo:</span> {{ ($curso->seccion?->periodo?->activo ?? false) ? 'Activo' : 'Inactivo' }}</span>
                    </div>
                </div>
                <a href="{{ \App\Filament\Pages\MisCursos::getUrl() }}" class="rounded border border-gray-300 px-3 py-1 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Volver a mis cursos</a>
            </div>
        </div>

        @php
            $completosGlobal = $this->estudiantesCompletos();
            $totalGlobal = count($niveles);
            $porcentajeGlobal = $totalGlobal > 0 ? (int) round(($completosGlobal / $totalGlobal) * 100) : 0;
            $colorGlobal = $porcentajeGlobal >= 100 ? 'bg-green-500' : ($porcentajeGlobal >= 30 ? 'bg-amber-500' : 'bg-gray-400');
        @endphp
        <div class="mb-3 rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-1 flex items-center justify-between text-sm">
                <span class="font-medium text-gray-700 dark:text-gray-200">Estudiantes completos</span>
                <span class="font-semibold text-gray-900 dark:text-white">{{ $completosGlobal }}/{{ $totalGlobal }} ({{ $porcentajeGlobal }}%)</span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuenow="{{ $porcentajeGlobal }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-2 rounded-full {{ $colorGlobal }}" style="width: {{ $porcentajeGlobal }}%"></div>
            </div>
        </div>
        <div class="mb-3 flex flex-wrap items-center gap-3">
            <input type="text" placeholder="Buscar por nombre o DNI..." class="rounded border border-gray-300 px-3 py-1 text-sm dark:border-gray-600 dark:bg-gray-800" oninput="filtrarTabla()">
            <select class="rounded border border-gray-300 px-2 py-1 text-sm dark:border-gray-600 dark:bg-gray-800" onchange="filtrarTabla()" id="filtro-estado">
                <option value="todos">Todos</option>
                <option value="pendientes">Con criterios pendientes</option>
                <option value="completos">Completos</option>
            </select>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="rounded bg-red-100 px-2 py-0.5 text-red-700 dark:bg-red-900 dark:text-red-200">PI</span>
                <span class="rounded bg-orange-100 px-2 py-0.5 text-orange-700 dark:bg-orange-900 dark:text-orange-200">I</span>
                <span class="rounded bg-yellow-100 px-2 py-0.5 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-200">P</span>
                <span class="rounded bg-blue-100 px-2 py-0.5 text-blue-700 dark:bg-blue-900 dark:text-blue-200">L</span>
                <span class="rounded bg-green-100 px-2 py-0.5 text-green-700 dark:bg-green-900 dark:text-green-200">D</span>
            </div>
        </div>

        @if (! $soloLectura)
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 bg-white p-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                <span class="text-gray-600 dark:text-gray-300">Seleccionados: {{ count($seleccionados) }}</span>
                <button type="button" wire:click="seleccionarTodos" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Seleccionar todos</button>
                <button type="button" wire:click="limpiarSeleccion" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Limpiar</button>
                <span class="text-gray-400">|</span>
                @foreach (['PI','I','P','L','D'] as $n)
                    <button type="button" wire:click="aplicarASeleccionados('{{ $n }}')" class="rounded bg-primary-600 px-2 py-1 text-xs text-white hover:bg-primary-700">{{ $n }}</button>
                @endforeach
                <button type="button" wire:click="aplicarASeleccionados('')" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Pendiente</button>
            </div>
        @endif

        <div class="overflow-x-auto" wire:loading.class="opacity-50 pointer-events-none" wire:target="guardar">
            <table class="w-full text-sm" id="tabla-calificaciones">
                <thead class="sticky top-0 bg-white dark:bg-gray-900">
                    {{-- Fila 1: competencias --}}
                    <tr>
                        <th scope="col" rowspan="2" class="sticky left-0 z-20 min-w-[260px] w-[280px] bg-white p-2 text-left align-bottom dark:bg-gray-900">Estudiante</th>
                        @foreach ($curso->competencias as $competencia)
                            <th scope="colgroup" colspan="{{ $competencia->criterios->count() }}" class="border-l border-gray-200 p-2 dark:border-gray-700 text-center">Competencia {{ $competencia->posicion }}</th>
                        @endforeach
                        <th scope="col" rowspan="2" class="p-2 text-center align-bottom">Nivel final</th>
                        <th scope="col" rowspan="2" class="p-2 text-center align-bottom">Nota</th>
                        <th scope="col" rowspan="2" class="p-2 text-center align-bottom">Condición</th>
                    </tr>
                    {{-- Fila 2: criterios --}}
                    <tr>
                        @foreach ($curso->competencias as $competencia)
                            @foreach ($competencia->criterios as $criterio)
                                @php $bordeFuerte = $competencia->posicion > 1 && $criterio->posicion === 1; @endphp
                                <th scope="col" class="border-l p-2 text-center {{ $bordeFuerte ? 'border-l-2 border-gray-400 dark:border-gray-500' : 'border-gray-200 dark:border-gray-700' }}">
                                    <div>Cr{{ $criterio->posicion }}</div>
                                    @if (! $soloLectura)
                                        <div class="mt-1 flex flex-wrap justify-center gap-1">
                                            @foreach (['PI','I','P','L','D'] as $n)
                                                <button type="button" wire:click="rellenarColumna({{ $criterio->getKey() }}, '{{ $n }}')" class="rounded bg-gray-100 px-1 py-0.5 text-[10px] text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">{{ $n }}</button>
                                            @endforeach
                                        </div>
                                    @endif
                                </th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($padron as $p)
                        @php $res = $this->resultado($p['id']); @endphp
                        @php
                            $guardadoCompleto = ! empty($originales[$p['id']] ?? []) && collect($originales[$p['id']])->every(fn ($n) => $n !== null && $n !== '');
                            $claseFila = 'bg-white dark:bg-gray-900';
                        @endphp
                        <tr class="border-t {{ $claseFila }} hover:bg-gray-50 dark:hover:bg-gray-800" data-estudiante="{{ $p['nombre'] }}" data-dni="{{ $p['dni'] }}" data-completo="{{ $guardadoCompleto ? '1' : '0' }}">
                            <td scope="row" class="sticky left-0 z-10 min-w-[260px] w-[280px] bg-inherit p-2">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        @if (! $soloLectura)
                                            <input type="checkbox" wire:model="seleccionados" value="{{ $p['id'] }}" class="rounded border-gray-300 dark:border-gray-600" aria-label="Seleccionar {{ $p['nombre'] }}">
                                        @endif
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $p['nombre'] }}</span>
                                    </div>
                                    @if (! $soloLectura)
                                        <div class="flex flex-wrap gap-1">
                                            @foreach (['PI','I','P','L','D'] as $n)
                                                <button type="button" wire:click="rellenarFila({{ $p['id'] }}, '{{ $n }}')" class="rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">{{ $n }}</button>
                                            @endforeach
                                            <button type="button" wire:click="rellenarFila({{ $p['id'] }}, '')" class="rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">Pend.</button>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            @foreach ($curso->competencias as $competencia)
                                @foreach ($competencia->criterios as $criterio)
                                    @php
                                        $nivelActual = $niveles[$p['id']][$criterio->getKey()] ?? null;
                                        $nivelOriginal = $originales[$p['id']][$criterio->getKey()] ?? null;
                                        $cambiado = $nivelActual !== $nivelOriginal;
                                    @endphp
                                    @php $bordeFuerte = $competencia->posicion > 1 && $criterio->posicion === 1; @endphp
                                    <td class="border-l p-2 {{ $bordeFuerte ? 'border-l-2 border-gray-400 dark:border-gray-500' : 'border-gray-200 dark:border-gray-700' }}">
                                        <select
                                            wire:model="niveles.{{ $p['id'] }}.{{ $criterio->getKey() }}"
                                            class="min-w-[110px] h-9 rounded border px-2 {{ $cambiado ? 'ring-2 ring-amber-400' : '' }}"
                                            @if($soloLectura) disabled @endif
                                            aria-label="{{ $p['nombre'] }} - Competencia {{ $competencia->posicion }} Criterio {{ $criterio->posicion }}"
                                            data-original="{{ $nivelOriginal ?? '' }}"
                                        >
                                            <option value="">Pendiente</option>
                                            @foreach (['PI','I','P','L','D'] as $n)
                                                <option value="{{ $n }}">{{ $n }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endforeach
                            @endforeach
                            <td class="p-2 text-center font-medium">{{ $res['nivel_final'] ?? 'Pendiente' }}</td>
                            <td class="p-2 text-center">{{ $res['nota'] ?? '—' }}</td>
                            <td class="p-2 text-center">
                                <span class="rounded px-2 py-0.5 text-xs {{ ($res['condicion'] ?? '') === 'Aprobado' ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200' : (($res['condicion'] ?? '') === 'Desaprobado' ? 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300') }}">
                                    {{ $res['condicion'] ?? 'Pendiente' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Barra de guardado sticky inferior --}}
        <div class="sticky bottom-0 z-20 mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-white/95 px-2 py-3 backdrop-blur dark:border-gray-700 dark:bg-gray-900/95">
            <div class="flex min-w-[220px] flex-1 items-center gap-3">
                <div class="h-2 w-32 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700" role="progressbar" aria-valuenow="{{ $porcentajeGlobal }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-2 rounded-full {{ $colorGlobal }}" style="width: {{ $porcentajeGlobal }}%"></div>
                </div>
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $completosGlobal }}/{{ $totalGlobal }} ({{ $porcentajeGlobal }}%)</span>
            </div>
            <span id="badge-cambios" class="rounded-full px-3 py-1 text-sm font-medium {{ $this->hayCambios() ? 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' }}">
                {{ $this->hayCambios() ? 'Cambios sin guardar' : 'Sin cambios' }}
            </span>
            @if (! $soloLectura)
                <x-filament::button id="btn-guardar" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar">
                    <span wire:loading.remove wire:target="guardar">Guardar avances</span>
                    <span wire:loading wire:target="guardar">Guardando…</span>
                </x-filament::button>
            @endif
        </div>
    @endif

    <script>
        function filtrarTabla() {
            const q = (document.querySelector('input[placeholder="Buscar por nombre o DNI..."]')?.value || '').toLowerCase();
            const filtro = document.getElementById('filtro-estado')?.value || 'todos';
            document.querySelectorAll('#tabla-calificaciones tbody tr').forEach(el => {
                const nombre = (el.dataset.estudiante || '').toLowerCase();
                const dni = (el.dataset.dni || '').toLowerCase();
                const completo = el.dataset.completo === '1';
                let visible = q === '' || nombre.includes(q) || dni.includes(q);
                if (visible) {
                    if (filtro === 'pendientes') visible = !completo;
                    else if (filtro === 'completos') visible = completo;
                }
                el.style.display = visible ? '' : 'none';
            });
        }

        (function () {
            function actualizarBadge() {
                const changed = Array.from(document.querySelectorAll('#tabla-calificaciones select')).some(s => (s.value || '') !== (s.dataset.original || ''));
                const badge = document.getElementById('badge-cambios');
                if (badge) {
                    badge.textContent = changed ? 'Cambios sin guardar' : 'Sin cambios';
                    badge.className = 'rounded-full px-3 py-1 text-sm font-medium ' + (changed ? 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300');
                }
                const btn = document.getElementById('btn-guardar');
                if (btn) {
                    btn.disabled = !changed;
                    btn.classList.toggle('opacity-50', !changed);
                    btn.classList.toggle('cursor-not-allowed', !changed);
                }
            }
            document.querySelectorAll('#tabla-calificaciones select').forEach(sel => {
                sel.addEventListener('change', actualizarBadge);
            });
            actualizarBadge();

            document.addEventListener('livewire:navigating', (e) => {
                const changed = Array.from(document.querySelectorAll('#tabla-calificaciones select')).some(s => (s.value || '') !== (s.dataset.original || ''));
                if (changed && !confirm('Hay cambios sin guardar. ¿Salir de todas formas?')) {
                    e.preventDefault();
                }
            });
        })();
    </script>

    <script>
        (function () {
            const nivelMap = { '1': 'PI', '2': 'I', '3': 'P', '4': 'L', '5': 'D' };
            document.addEventListener('keydown', function (e) {
                const active = document.activeElement;
                if (!active || active.tagName !== 'SELECT' || !active.closest('#tabla-calificaciones')) return;

                if (nivelMap[e.key]) {
                    e.preventDefault();
                    active.value = nivelMap[e.key];
                    active.dispatchEvent(new Event('change', { bubbles: true }));
                    return;
                }
                if (e.key === '0' || e.key === ' ') {
                    e.preventDefault();
                    active.value = '';
                    active.dispatchEvent(new Event('change', { bubbles: true }));
                    return;
                }

                const td = active.closest('td');
                if (!td) return;
                const tr = td.closest('tr');
                const selects = Array.from(tr.querySelectorAll('select'));
                const idx = selects.indexOf(active);
                if (e.key === 'ArrowRight' && idx < selects.length - 1) {
                    e.preventDefault(); selects[idx + 1].focus();
                } else if (e.key === 'ArrowLeft' && idx > 0) {
                    e.preventDefault(); selects[idx - 1].focus();
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const nextTr = tr.nextElementSibling;
                    if (nextTr) {
                        const nextSelects = nextTr.querySelectorAll('select');
                        if (nextSelects[idx]) nextSelects[idx].focus();
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prevTr = tr.previousElementSibling;
                    if (prevTr) {
                        const prevSelects = prevTr.querySelectorAll('select');
                        if (prevSelects[idx]) prevSelects[idx].focus();
                    }
                }
            });
        })();
    </script>
</x-filament-panels::page>