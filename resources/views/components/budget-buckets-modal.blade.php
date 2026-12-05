@props([
    'show' => false,
    'editableBuckets' => [],
    'bucketsError' => null,
])

@if ($show)
    @php
        $totalAllocation = 0.0;
        foreach ($editableBuckets as $b) {
            if (($b['key'] ?? '') !== 'debts') {
                $totalAllocation += (float) ($b['allocation_percent'] ?? 0);
            }
        }
    @endphp
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
        x-data
        x-on:keydown.escape.window="$wire.set('showBucketsModal', false)"
    >
        <div class="bg-zinc-900 border border-zinc-800 rounded-3xl max-w-xl w-full p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
                <div>
                    <h3 class="text-lg font-bold text-white tracking-tight">Configurar Grupos de Gasto</h3>
                    <p class="text-xs text-zinc-400">Personaliza los nombres y porcentajes mensuales de tu hoja; se conservarán al iniciar el siguiente mes.</p>
                </div>
                <button
                    type="button"
                    wire:click="$set('showBucketsModal', false)"
                    aria-label="Cerrar modal"
                    class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            @if ($bucketsError)
                <x-alert variant="error">
                    <span>{{ $bucketsError }}</span>
                </x-alert>
            @endif

            <form wire:submit="saveBuckets" class="space-y-4">
                <div class="space-y-2.5">
                    @foreach ($editableBuckets as $id => $bucket)
                        <div wire:key="edit-bucket-{{ $id }}" class="flex flex-col sm:flex-row sm:items-center gap-2 p-3 rounded-2xl bg-zinc-950/60 border border-zinc-800">
                            <div class="flex-1 min-w-0">
                                <label for="bucket-name-{{ $id }}" class="sr-only">Nombre del grupo</label>
                                <x-input
                                    id="bucket-name-{{ $id }}"
                                    wire:model="editableBuckets.{{ $id }}.name"
                                    placeholder="Nombre del grupo"
                                />
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <div class="w-28">
                                    <label for="bucket-pct-{{ $id }}" class="sr-only">Porcentaje</label>
                                    <x-input
                                        id="bucket-pct-{{ $id }}"
                                        wire:model.live.debounce.200ms="editableBuckets.{{ $id }}.allocation_percent"
                                        type="number"
                                        step="0.5"
                                        min="0"
                                        max="100"
                                        class="font-mono tabular-nums text-right"
                                    />
                                </div>
                                <span class="text-xs text-zinc-400 font-mono">%</span>

                                @if (! ($bucket['is_core'] ?? true))
                                    <button
                                        type="button"
                                        wire:click="deleteCustomBucket({{ $id }})"
                                        aria-label="Eliminar grupo personalizado"
                                        class="p-2 rounded-xl text-rose-400 hover:bg-rose-950/40 min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between text-xs px-1">
                    <span class="text-zinc-400">Suma de grupos porcentuales (sin Deudas):</span>
                    <span class="font-mono font-bold tabular-nums {{ abs($totalAllocation - 100.0) < 0.01 ? 'text-emerald-400' : 'text-amber-300' }}">
                        {{ number_format($totalAllocation, 1) }}%
                    </span>
                </div>

                {{-- Add Custom Group --}}
                <div class="pt-3 border-t border-zinc-800 space-y-2">
                    <div class="text-xs font-semibold text-zinc-300">Agregar grupo adicional (opcional)</div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <div class="flex-1">
                            <x-input wire:model="newBucketName" placeholder="Ej. Educación, Salud, Mascotas" />
                        </div>
                        <div class="flex items-center gap-2 sm:w-32">
                            <x-input wire:model="newBucketPercent" type="number" step="0.5" min="0" max="100" placeholder="0" class="font-mono tabular-nums text-right" />
                            <span class="text-xs text-zinc-400 font-mono">%</span>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-zinc-800">
                    <x-button wire:click="$set('showBucketsModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                        Cancelar
                    </x-button>
                    <x-button type="submit" variant="primary" class="min-h-[44px]">
                        Guardar Grupos
                    </x-button>
                </div>
            </form>
        </div>
    </div>
@endif
