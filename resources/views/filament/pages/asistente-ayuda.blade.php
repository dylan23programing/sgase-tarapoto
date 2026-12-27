<x-filament-panels::page>
    <div class="space-y-6">
        <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Consultar la ayuda</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Este asistente responde consultas sobre los procedimientos del sistema para su rol. No consulta ni muestra datos académicos.
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $this->iaDisponible() ? 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' }}">
                    {{ $this->iaDisponible() ? 'IA disponible' : 'Modo local' }}
                </span>
            </div>

            <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200" role="note">
                <strong>Privacidad:</strong> no escriba datos personales de estudiantes (DNI, nombres, calificaciones ni otra información sensible). El historial de esta conversación no se guarda en la base de datos.
            </div>

            <div class="mt-4">
                <p class="mb-2 text-sm font-medium text-gray-700 dark:text-gray-200">Preguntas sugeridas</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->preguntasSugeridas() as $sugerida)
                        <button
                            type="button"
                            wire:click="preguntarSugerida(@js($sugerida))"
                            class="rounded-full border border-gray-300 bg-gray-50 px-3 py-1 text-left text-xs text-gray-700 transition hover:border-primary-400 hover:bg-primary-50 hover:text-primary-700 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                        >
                            {{ $sugerida }}
                        </button>
                    @endforeach
                </div>
            </div>

            <form wire:submit="enviar" class="mt-4 space-y-2">
                <label for="pregunta-asistente" class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                    Escriba su pregunta
                </label>
                <textarea
                    id="pregunta-asistente"
                    wire:model="pregunta"
                    rows="3"
                    maxlength="{{ (int) config('ayuda.max_caracteres_pregunta', 500) }}"
                    placeholder="Ej. ¿Cómo registro las calificaciones de mi curso?"
                    class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                ></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        Máximo {{ (int) config('ayuda.max_caracteres_pregunta', 500) }} caracteres.
                    </span>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            wire:click="limpiar"
                            class="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                        >
                            Limpiar conversación
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="enviar,preguntarSugerida"
                            class="rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-primary-700 disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="enviar,preguntarSugerida">Enviar pregunta</span>
                            <span wire:loading wire:target="enviar,preguntarSugerida">Consultando…</span>
                        </button>
                    </div>
                </div>
                @error('pregunta')
                    <p class="text-sm text-red-600 dark:text-red-300">{{ $message }}</p>
                @enderror
            </form>

            @if ($error)
                <div class="mt-3 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-200" role="alert">
                    {{ $error }}
                </div>
            @endif
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-bold text-gray-900 dark:text-gray-100">Conversación</h2>

            @if ($limpiada && $conversacion === [])
                <p class="rounded-md border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    Conversación limpia. Puede realizar una nueva consulta.
                </p>
            @endif

            @forelse ($conversacion as $mensaje)
                <article class="mb-4 space-y-3 rounded-md border border-gray-200 p-4 last:mb-0 dark:border-gray-700" wire:key="mensaje-{{ $loop->index }}">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Su pregunta</p>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $mensaje['pregunta'] }}</p>
                    </div>

                    <div>
                        @php
                            $etiquetaEstado = match ($mensaje['estado']) {
                                \App\Services\Ayuda\AsistenteAyudaService::ESTADO_IA => 'Respuesta con IA',
                                \App\Services\Ayuda\AsistenteAyudaService::ESTADO_LOCAL => 'Respuesta local de respaldo',
                                default => 'Sin coincidencias',
                            };
                            $claseEstado = match ($mensaje['estado']) {
                                \App\Services\Ayuda\AsistenteAyudaService::ESTADO_IA => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-200',
                                \App\Services\Ayuda\AsistenteAyudaService::ESTADO_LOCAL => 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-200',
                                default => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                            };
                        @endphp
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $claseEstado }}">
                            {{ $etiquetaEstado }}
                        </span>
                    </div>

                    <div class="space-y-2 text-sm leading-relaxed text-gray-700 dark:text-gray-200 [&_h3]:mt-2 [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-2 [&_strong]:font-semibold [&_ul]:list-disc [&_ul]:pl-5">
                        {!! \Illuminate\Support\Str::markdown($mensaje['respuesta'], ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                    </div>

                    @if (! empty($mensaje['fuentes']))
                        <div class="border-t border-gray-200 pt-3 dark:border-gray-700">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fuentes</p>
                            <ul class="mt-1 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                @foreach ($mensaje['fuentes'] as $fuente)
                                    <li>{{ $fuente['titulo'] }} — {{ $fuente['encabezado'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </article>
            @empty
                @if (! $limpiada)
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Aún no ha realizado consultas. Escriba una pregunta o seleccione una sugerencia para comenzar.
                    </p>
                @endif
            @endforelse
        </section>
    </div>
</x-filament-panels::page>
