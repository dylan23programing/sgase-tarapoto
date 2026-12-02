<x-filament-panels::page>
    @php $solicitudes = $this->solicitudes(); @endphp
    <div class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label for="filtro-estado-reap" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Estado</label>
                <select id="filtro-estado-reap" wire:model.live="filtroEstado" class="rounded border border-gray-300 px-2 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800">
                    <option value="todos">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="aprobada">Aprobada</option>
                    <option value="rechazada">Rechazada</option>
                </select>
            </div>
            <div class="min-w-[260px] flex-1">
                <label for="busqueda-reap" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Buscar curso</label>
                <input id="busqueda-reap" type="text" wire:model.live.debounce.300ms="busqueda" placeholder="Nombre del curso..." class="w-full rounded border border-gray-300 px-3 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800">
            </div>
        </div>

        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Curso</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Sección</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Periodo</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Programa</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Solicitado por</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Fecha</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Estado</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Resolución</th>
                            <th scope="col" class="border-b border-gray-200 p-3 text-left font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-200">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($solicitudes as $s)
                            @php
                                $antigua = $s->estado === 'pendiente' && $s->solicitado_at && $s->solicitado_at->lt(now()->subDays(3));
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/60 {{ $antigua ? 'border-l-4 border-red-500 bg-red-50/40 dark:bg-red-950/20' : '' }}">
                                <td class="p-3 text-gray-900 dark:text-gray-100">{{ $s->cursoProgramado?->curso?->nombre ?? '—' }}</td>
                                <td class="p-3 text-gray-700 dark:text-gray-300">{{ $s->cursoProgramado?->seccion?->denominacion?->value ?? '—' }}</td>
                                <td class="p-3 text-gray-700 dark:text-gray-300">{{ $s->cursoProgramado?->seccion?->periodo?->identificador ?? '—' }}</td>
                                <td class="p-3 text-gray-700 dark:text-gray-300">{{ $s->cursoProgramado?->seccion?->plan?->programa?->nombre ?? '—' }}</td>
                                <td class="p-3 text-gray-700 dark:text-gray-300">{{ $s->solicitadoPor?->nombreCompleto() ?? '—' }}</td>
                                <td class="p-3 text-gray-700 dark:text-gray-300">{{ $s->solicitado_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="p-3">
                                    @if ($s->estado === 'pendiente')
                                        <span class="inline-flex rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-700 dark:bg-yellow-900 dark:text-yellow-200">Pendiente</span>
                                    @elseif ($s->estado === 'aprobada')
                                        <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900 dark:text-green-200">Aprobada</span>
                                    @elseif ($s->estado === 'rechazada')
                                        <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900 dark:text-red-200">Rechazada</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $s->estado }}</span>
                                    @endif
                                </td>
                                <td class="p-3 text-gray-700 dark:text-gray-300">
                                    @if ($s->resueltoPor)
                                        {{ $s->resueltoPor->nombreCompleto() }}<br>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $s->resuelto_at?->format('d/m/Y H:i') }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="p-3">
                                    @if ($s->estado === 'pendiente')
                                        <div class="flex flex-wrap gap-2">
                                            <button wire:click="pedirConfirmacion({{ $s->getKey() }}, 'aprobar')" wire:loading.attr="disabled" class="rounded bg-green-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 disabled:opacity-50">
                                                Aprobar
                                            </button>
                                            <button wire:click="pedirConfirmacion({{ $s->getKey() }}, 'rechazar')" wire:loading.attr="disabled" class="rounded bg-red-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:opacity-50">
                                                Rechazar
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-500 dark:text-gray-400">Sin acciones</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                    <div class="flex flex-col items-center gap-2">
                                        <svg class="h-8 w-8 text-gray-400 dark:text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                        </svg>
                                        <span>No hay solicitudes que coincidan con los filtros.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $solicitudes->links() }}
        </div>
    </div>

    <x-filament::modal id="confirmar-reapertura" width="sm">
        <x-slot name="heading">
            {{ $confirmarAccion === 'aprobar' ? 'Aprobar reapertura' : 'Rechazar reapertura' }}
        </x-slot>
        @php $solicitudConfirmar = $this->solicitudConfirmar(); @endphp
        <p class="text-sm text-gray-700 dark:text-gray-300">
            {{ $confirmarAccion === 'aprobar'
                ? '¿Confirmas la aprobación de esta solicitud de reapertura?'
                : '¿Confirmas el rechazo de esta solicitud de reapertura?' }}
        </p>
        @if ($solicitudConfirmar)
            <p class="mt-2 text-sm font-medium text-gray-900 dark:text-white">
                {{ $solicitudConfirmar->cursoProgramado?->curso?->nombre ?? 'Curso' }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Sección {{ $solicitudConfirmar->cursoProgramado?->seccion?->denominacion?->value ?? '—' }}
                · {{ $solicitudConfirmar->cursoProgramado?->seccion?->periodo?->identificador ?? '—' }}
            </p>
        @endif
        <x-slot name="footer">
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="cancelarConfirmacion" class="rounded border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                    Cancelar
                </button>
                <button type="button" wire:click="confirmar" wire:loading.attr="disabled" class="rounded px-3 py-1.5 text-sm font-medium text-white {{ $confirmarAccion === 'aprobar' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }}">
                    <span wire:loading.remove>Confirmar</span>
                    <span wire:loading>Procesando...</span>
                </button>
            </div>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>