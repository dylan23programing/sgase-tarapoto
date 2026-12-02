@php
    $periodoTopbar = \App\Models\PeriodoAcademico::query()->where('activo', true)->first();
@endphp

<div class="flex items-center text-sm text-gray-600 dark:text-gray-300">
    @if ($periodoTopbar)
        <span class="font-medium">{{ $periodoTopbar->identificador }}</span>
    @else
        <span class="font-medium">SGASE Tarapoto</span>
    @endif
</div>