@php
    $usuarioTopbar = auth()->user();
    $periodoTopbar = \App\Models\PeriodoAcademico::query()->where('activo', true)->first();
    $rolTopbar = $usuarioTopbar?->esAdministrador()
        ? 'Administrador del Sistema'
        : ($usuarioTopbar?->esSecretarioAcademico() ? 'Secretario Académico' : 'Docente');
@endphp

<div class="space-y-0.5 px-3 py-2 text-xs text-gray-500 dark:text-gray-400">
    <p class="truncate font-semibold text-gray-900 dark:text-white">{{ $usuarioTopbar?->nombreCompleto() }}</p>
    <p class="truncate">{{ $rolTopbar }}</p>
    @if ($periodoTopbar)
        <p class="truncate text-gray-400 dark:text-gray-500">{{ $periodoTopbar->identificador }}</p>
    @endif
</div>