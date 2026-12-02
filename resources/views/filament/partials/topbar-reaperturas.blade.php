@php
    $usuarioTopbar = auth()->user();
    $solicitudesPendientesTopbar = 0;
    if ($usuarioTopbar?->esAdministrador()) {
        $solicitudesPendientesTopbar = (int) cache()->remember('topbar.solicitudes_pendientes', 30, fn () => \App\Models\SolicitudReapertura::query()->where('estado', 'pendiente')->count());
    }
@endphp

@if ($usuarioTopbar?->esAdministrador())
    <a href="{{ \App\Filament\Pages\SolicitudesReapertura::getUrl() }}"
       class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200"
       aria-label="Solicitudes de reapertura pendientes">
        <x-filament::icon icon="heroicon-o-arrow-path" class="h-5 w-5" />
        @if ($solicitudesPendientesTopbar > 0)
            <span class="absolute -right-0.5 -top-0.5 inline-flex min-h-[1.1rem] min-w-[1.1rem] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                {{ $solicitudesPendientesTopbar > 99 ? '99+' : $solicitudesPendientesTopbar }}
            </span>
        @endif
    </a>
@endif