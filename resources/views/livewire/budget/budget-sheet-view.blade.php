<div class="min-h-screen-safe flex flex-col w-full max-w-full">
    <x-app-header title="Hoja Presupuestaria" active="budget">
        <x-slot:actions>
            @if ($periods->isNotEmpty())
                <select
                    wire:change="switchPeriod($event.target.value)"
                    aria-label="Seleccionar período mensual"
                    class="bg-zinc-800 border border-zinc-700 text-white text-xs sm:text-sm rounded-xl px-2.5 sm:px-3 py-2 min-h-[44px] outline-none focus:border-indigo-500 cursor-pointer"
                >
                    @foreach ($periods as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $selectedPeriodId)>
                            {{ $p->period_start->translatedFormat('F Y') }}
                        </option>
                    @endforeach
                </select>
            @endif

            <x-button wire:click="openCreateModal" variant="primary" size="sm" class="min-h-[44px] px-3 sm:px-4">
                <span>+ Nueva Partida</span>
            </x-button>
        </x-slot:actions>
    </x-app-header>

    {{-- Main Container --}}
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 space-y-6">
        @if ($feedbackMessage)
            <div wire:key="sheet-feedback-{{ md5($feedbackMessage) }}">
                <x-alert variant="success" dismissible>
                    <span>{{ $feedbackMessage }}</span>
                </x-alert>
            </div>
        @endif

        {{-- Global Liquidity & Capital Banner --}}
        <livewire:budget.global-liquidity-banner :workspace-id="$selectedWorkspaceId" :period-id="$selectedPeriodId" wire:key="budget-global-liquidity-banner-{{ $selectedPeriodId }}" />

        {{-- Carryover Continuity Strip from Global Accounts --}}
        @if ($liquidityMetrics && ($liquidityMetrics->previousPeriodLabel !== null || (float) $totalLiquidCash > 0))
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl bg-indigo-950/40 border border-indigo-500/20 text-xs">
                <div class="flex flex-wrap items-center gap-3 text-zinc-300">
                    <span>
                        Ahorro arrastrado en cuentas (USD):
                        <strong class="font-mono tabular-nums text-emerald-400">+${{ number_format((float) $liquidityMetrics->previousPeriodSavings, 2) }} USD</strong>
                    </span>
                    <span class="text-zinc-600 hidden sm:inline">•</span>
                    <span>
                        Saldo global actual en cuentas:
                        <strong class="font-mono tabular-nums text-white">${{ number_format((float) $totalLiquidCash, 2) }} USD</strong>
                    </span>
                </div>
                <span class="text-[11px] text-indigo-300">Solo muestra movimientos de este mes + gastos recurrentes heredados</span>
            </div>
        @endif

        {{-- Filtered Summary Strip --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-zinc-800/90 rounded-2xl overflow-hidden border border-zinc-800">
            <div class="bg-zinc-950/80 p-4 space-y-1">
                <div class="text-xs text-zinc-400">Ingresos filtrados</div>
                <div class="text-xl font-bold font-mono tabular-nums text-emerald-400">
                    +${{ number_format((float) $summaryIncome, 2) }}
                </div>
            </div>
            <div class="bg-zinc-950/80 p-4 space-y-1">
                <div class="text-xs text-zinc-400">Gastos filtrados</div>
                <div class="text-xl font-bold font-mono tabular-nums text-white">
                    ${{ number_format((float) $summaryExpense, 2) }}
                </div>
            </div>
            <div class="bg-zinc-950/80 p-4 space-y-1">
                <div class="text-xs text-zinc-400">Pendiente por pagar</div>
                <div class="text-xl font-bold font-mono tabular-nums text-amber-300">
                    ${{ number_format((float) $summaryPending, 2) }}
                </div>
            </div>
            <div class="bg-zinc-950/80 p-4 space-y-1">
                <div class="text-xs text-zinc-400">Ya pagado</div>
                <div class="text-xl font-bold font-mono tabular-nums text-indigo-300">
                    ${{ number_format((float) $summaryPaid, 2) }}
                </div>
            </div>
        </div>

        {{-- Filter Controls --}}
        <section aria-label="Filtros de partidas" class="bg-zinc-900/75 border border-zinc-800 p-4 rounded-2xl space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                {{-- Search + Type + Status --}}
                <div class="flex flex-wrap items-center gap-2.5 flex-1">
                    <div class="w-full sm:w-64">
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Buscar partida..."
                            aria-label="Buscar partida"
                            class="w-full bg-zinc-950 border border-zinc-800 text-white placeholder-zinc-500 rounded-xl px-3 py-2 text-sm min-h-[44px] outline-none focus:border-indigo-500"
                        />
                    </div>

                    {{-- Type Filter --}}
                    <div class="inline-flex items-center gap-1 bg-zinc-950/70 p-1 rounded-xl border border-zinc-800">
                        @foreach (['all' => 'Todos', 'expense' => 'Gastos', 'income' => 'Ingresos'] as $tKey => $tLabel)
                            @if ($typeFilter === $tKey)
                                <button
                                    type="button"
                                    wire:click="$set('typeFilter', '{{ $tKey }}')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] bg-indigo-600 text-white cursor-pointer"
                                >
                                    {{ $tLabel }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="$set('typeFilter', '{{ $tKey }}')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] text-zinc-400 hover:text-white cursor-pointer"
                                >
                                    {{ $tLabel }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    {{-- Status Filter --}}
                    <div class="inline-flex items-center gap-1 bg-zinc-950/70 p-1 rounded-xl border border-zinc-800">
                        @foreach (['all' => 'Estado: Todos', 'pending' => 'Pendientes', 'paid' => 'Pagados'] as $sKey => $sLabel)
                            @if ($statusFilter === $sKey)
                                <button
                                    type="button"
                                    wire:click="$set('statusFilter', '{{ $sKey }}')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] bg-indigo-600 text-white cursor-pointer"
                                >
                                    {{ $sLabel }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="$set('statusFilter', '{{ $sKey }}')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] text-zinc-400 hover:text-white cursor-pointer"
                                >
                                    {{ $sLabel }}
                                </button>
                            @endif
                        @endforeach
                    </div>
                </div>

                @if ($search !== '' || $statusFilter !== 'all' || $quincenaFilter !== 'all' || $bucketFilter !== 'all' || $typeFilter !== 'all' || $recurringFilter !== 'all')
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="text-xs font-semibold text-zinc-400 hover:text-white px-3 py-2 rounded-xl border border-zinc-800 hover:bg-zinc-800 min-h-[44px] self-start lg:self-auto cursor-pointer"
                    >
                        Limpiar filtros
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-zinc-800/70">
                {{-- Quincena Filter Pills --}}
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-zinc-400">Quincena:</span>
                    @foreach (['all' => 'Todas', 'q1' => 'Primera (Q1: 1–15)', 'q2' => 'Segunda (Q2: 16–30)'] as $qKey => $qLabel)
                        @if ($quincenaFilter === $qKey)
                            <button
                                type="button"
                                wire:click="$set('quincenaFilter', '{{ $qKey }}')"
                                class="px-3 py-2 rounded-xl text-xs font-semibold min-h-[44px] bg-indigo-600 text-white cursor-pointer"
                            >
                                {{ $qLabel }}
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="$set('quincenaFilter', '{{ $qKey }}')"
                                class="px-3 py-2 rounded-xl text-xs font-semibold min-h-[44px] bg-zinc-800 text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors cursor-pointer"
                            >
                                {{ $qLabel }}
                            </button>
                        @endif
                    @endforeach
                </div>

                {{-- Secondary Filters: Recurring & Bucket --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($recurringFilter === 'recurring')
                        <button
                            type="button"
                            wire:click="$set('recurringFilter', 'all')"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold min-h-[44px] flex items-center gap-2 bg-indigo-600 text-white cursor-pointer"
                        >
                            <span>Solo Recurrentes</span>
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="$set('recurringFilter', 'recurring')"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold min-h-[44px] flex items-center gap-2 bg-zinc-800 text-zinc-300 hover:bg-zinc-700 hover:text-white transition-colors cursor-pointer"
                        >
                            <span>Solo Recurrentes</span>
                        </button>
                    @endif

                    <select wire:model.live="bucketFilter" aria-label="Filtrar por bloque" class="bg-zinc-800 border border-zinc-700 text-white text-xs rounded-xl px-3 py-2 min-h-[44px] outline-none focus:border-indigo-500 cursor-pointer">
                        <option value="all">Todos los Bloques</option>
                        @foreach ($buckets as $b)
                            <option value="{{ $b->key }}">{{ $b->name }}</option>
                        @endforeach
                    </select>

                    <x-button wire:click="openBucketsModal" variant="neutral" size="xs" class="min-h-[44px] bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 px-3">
                        <span>Configurar Grupos</span>
                    </x-button>
                </div>
            </div>
        </section>

        {{-- Mobile Cards View (md:hidden) --}}
        <div class="md:hidden space-y-3">
            @forelse ($items as $item)
                @php
                    $totalAmount = bcadd((string) $item->amount_q1, (string) $item->amount_q2, 2);
                @endphp
                <article wire:key="item-card-{{ $item->id }}" class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="font-semibold text-white text-sm truncate">{{ $item->title }}</div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-zinc-400">
                                <span>{{ $item->item_type === 'income' ? 'Ingreso' : ($item->budgetBucket?->name ?? 'General') }}</span>
                                @if ($item->account)
                                    <span class="text-zinc-600">·</span>
                                    <span>{{ $item->account->name }}</span>
                                @endif
                                @if ($item->is_recurring)
                                    <x-badge variant="primary" size="xs">Recurrente</x-badge>
                                @endif
                            </div>
                        </div>

                        <div class="text-right shrink-0 font-mono tabular-nums font-bold text-base {{ $item->item_type === 'income' ? 'text-emerald-400' : 'text-white' }}">
                            {{ $item->item_type === 'income' ? '+' : '-' }}${{ number_format((float) $totalAmount, 2) }}
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs font-mono tabular-nums text-zinc-400 bg-zinc-950/60 border border-zinc-800/80 rounded-xl px-3 py-2">
                        <span>Q1: ${{ number_format((float) $item->amount_q1, 2) }}</span>
                        <span>Q2: ${{ number_format((float) $item->amount_q2, 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <button
                            type="button"
                            wire:click="toggleStatus({{ $item->id }})"
                            class="flex-1 px-3 py-2 rounded-xl text-xs font-bold min-h-[44px] cursor-pointer transition-colors {{ $item->status === 'paid' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-200 border border-amber-500/30' }}"
                        >
                            {{ $item->status === 'paid' ? 'Pagado ✓' : 'Pendiente · Pagar' }}
                        </button>

                        <button
                            type="button"
                            wire:click="openEditModal({{ $item->id }})"
                            class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 min-h-[44px] cursor-pointer"
                        >
                            Editar
                        </button>

                        <button
                            type="button"
                            wire:click="deleteItem({{ $item->id }})"
                            wire:confirm="¿Eliminar esta partida? Si ya fue pagada se revertirá su efecto en cuenta y deuda."
                            class="p-2.5 text-zinc-400 hover:text-rose-400 bg-zinc-800/80 border border-zinc-700 rounded-xl min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
                            aria-label="Eliminar {{ $item->title }}"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                        </button>
                    </div>
                </article>
            @empty
                <div class="text-center py-10 px-4 text-zinc-400 text-sm bg-zinc-900/50 rounded-2xl border border-zinc-800 space-y-3">
                    <p>No se encontraron partidas con los filtros seleccionados.</p>
                    <x-button wire:click="openCreateModal" variant="primary" size="sm" class="min-h-[44px]">
                        + Nueva Partida
                    </x-button>
                </div>
            @endforelse
        </div>

        {{-- Desktop Table View (hidden md:block) --}}
        <div class="hidden md:block overflow-x-auto rounded-2xl border border-zinc-800 bg-zinc-900/60">
            <table class="w-full text-left text-sm text-zinc-300">
                <thead class="bg-zinc-900/90 text-xs text-zinc-400 border-b border-zinc-800">
                    <tr>
                        <th class="px-4 py-3.5 font-semibold">Partida / Concepto</th>
                        <th class="px-4 py-3.5 font-semibold">Bloque</th>
                        <th class="px-4 py-3.5 text-right font-mono font-semibold">Q1 (1–15)</th>
                        <th class="px-4 py-3.5 text-right font-mono font-semibold">Q2 (16–30)</th>
                        <th class="px-4 py-3.5 text-right font-mono font-semibold">Total ($)</th>
                        <th class="px-4 py-3.5 text-center font-semibold">Estado</th>
                        <th class="px-4 py-3.5 text-right font-semibold">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800/60 font-mono text-xs sm:text-sm">
                    @forelse ($items as $item)
                        @php
                            $totalAmount = bcadd((string) $item->amount_q1, (string) $item->amount_q2, 2);
                        @endphp
                        <tr wire:key="item-row-{{ $item->id }}" class="hover:bg-zinc-800/35 transition-colors">
                            <td class="px-4 py-3 font-sans">
                                <div class="font-semibold text-white flex flex-wrap items-center gap-2">
                                    <span>{{ $item->title }}</span>
                                    @if ($item->item_type === 'income')
                                        @if ($item->income_category === 'salary')
                                            <span class="text-[11px] bg-indigo-500/10 text-indigo-300 border border-indigo-500/30 px-1.5 py-0.5 rounded font-medium">Sueldo</span>
                                        @elseif ($item->income_category === 'side_projects')
                                            <span class="text-[11px] bg-cyan-500/10 text-cyan-300 border border-cyan-500/30 px-1.5 py-0.5 rounded font-medium">Side Project</span>
                                        @elseif ($item->income_category === 'investments')
                                            <span class="text-[11px] bg-amber-500/10 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded font-medium">Inversión</span>
                                        @else
                                            <span class="text-[11px] bg-emerald-500/10 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded font-medium">Ingreso</span>
                                        @endif
                                    @endif
                                    @if ($item->account)
                                        <span class="text-[11px] bg-zinc-800 text-zinc-300 border border-zinc-700 px-1.5 py-0.5 rounded">
                                            {{ $item->account->name }}
                                        </span>
                                    @endif
                                    @if ($item->is_recurring)
                                        <span class="text-[11px] bg-indigo-500/10 text-indigo-300 px-1.5 py-0.5 rounded border border-indigo-500/30">
                                            Recurrente
                                        </span>
                                    @endif
                                    @if ($item->minimum_payment_protected)
                                        <span class="text-[11px] bg-amber-500/10 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded">Mínimo Protegido</span>
                                    @endif
                                </div>
                                @if ($item->debt)
                                    <div class="text-xs text-indigo-300 mt-0.5 font-mono tabular-nums">
                                        Pasivo: {{ $item->debt->name }} (Saldo: ${{ number_format((float) $item->debt->current_balance, 2) }})
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-sans text-xs text-zinc-300">
                                @if ($item->item_type === 'income')
                                    <span class="text-emerald-400 font-medium">
                                        @if ($item->income_category === 'salary') Sueldo Mensual
                                        @elseif ($item->income_category === 'side_projects') Emprendimiento
                                        @elseif ($item->income_category === 'investments') Rendimiento
                                        @else Ingreso
                                        @endif
                                    </span>
                                @else
                                    {{ $item->budgetBucket?->name ?? 'General' }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums {{ $item->item_type === 'income' ? 'text-emerald-300' : 'text-zinc-300' }}">
                                ${{ number_format((float) $item->amount_q1, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums {{ $item->item_type === 'income' ? 'text-emerald-300' : 'text-zinc-300' }}">
                                ${{ number_format((float) $item->amount_q2, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums {{ $item->item_type === 'income' ? 'text-emerald-400' : 'text-white' }}">
                                {{ $item->item_type === 'income' ? '+' : '-' }}${{ number_format((float) $totalAmount, 2) }}
                            </td>
                            <td class="px-4 py-3 text-center font-sans">
                                <button
                                    type="button"
                                    wire:click="toggleStatus({{ $item->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors min-h-[40px] cursor-pointer {{ $item->status === 'paid' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 hover:bg-emerald-500/30' : 'bg-amber-500/20 text-amber-200 border border-amber-500/30 hover:bg-amber-500/30' }}"
                                >
                                    {{ $item->status === 'paid' ? 'Pagado ✓' : 'Pendiente' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 text-right font-sans">
                                <div class="flex items-center justify-end gap-1">
                                    <button
                                        type="button"
                                        wire:click="openEditModal({{ $item->id }})"
                                        class="p-2 text-zinc-400 hover:text-white transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center rounded-lg hover:bg-zinc-800 cursor-pointer"
                                        title="Editar"
                                        aria-label="Editar {{ $item->title }}"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deleteItem({{ $item->id }})"
                                        wire:confirm="¿Eliminar esta partida? Si ya fue pagada se revertirá su efecto en cuenta y deuda."
                                        class="p-2 text-zinc-400 hover:text-rose-400 transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center rounded-lg hover:bg-zinc-800 cursor-pointer"
                                        title="Eliminar"
                                        aria-label="Eliminar {{ $item->title }}"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-zinc-400 font-sans">
                                No se encontraron partidas con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Create / Edit Modal --}}
    @if ($showItemModal)
        <div
            wire:keydown.escape="$set('showItemModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">
                        {{ $editingItemId ? 'Editar Partida Presupuestaria' : 'Nueva Partida Presupuestaria' }}
                    </h3>
                    <button
                        type="button"
                        wire:click="$set('showItemModal', false)"
                        class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Cerrar modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveItem" class="space-y-4">
                    {{-- Title --}}
                    <div>
                        <label for="sheet-title" class="block text-xs font-semibold text-zinc-300 mb-1">Título / Concepto</label>
                        <x-input id="sheet-title" name="title" wire:model="title" placeholder="Ej: Pago de Luz, Alquiler, Servidor Contabo" />
                    </div>

                    {{-- Amount USD + Distribution Presets --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="sheet-total" class="block text-xs font-semibold text-zinc-300">Monto Total ($ USD)</label>
                            <button
                                type="button"
                                wire:click="$toggle('showCurrencyConverter')"
                                class="text-xs text-indigo-400 hover:text-indigo-300 transition-colors flex items-center gap-1 font-medium py-1 cursor-pointer"
                            >
                                <span>{{ $showCurrencyConverter ? 'Ocultar conversor' : 'Calcular en Bs / COP' }}</span>
                            </button>
                        </div>

                        <x-input id="sheet-total" name="totalAmount" wire:model.live.debounce.250ms="totalAmount" type="number" step="0.01" placeholder="Ej: 50.00" class="font-mono tabular-nums text-base" />

                        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div class="inline-flex rounded-xl p-1 bg-zinc-950 border border-zinc-800 text-xs gap-1">
                                @if ($splitMode === 'equal')
                                    <button type="button" wire:click="setDistribution('equal')" class="px-2.5 py-1.5 rounded-lg font-medium bg-indigo-600 text-white cursor-pointer">50% / 50%</button>
                                @else
                                    <button type="button" wire:click="setDistribution('equal')" class="px-2.5 py-1.5 rounded-lg font-medium text-zinc-300 hover:text-white cursor-pointer">50% / 50%</button>
                                @endif

                                @if ($splitMode === 'manual' && bccomp($amountQ2, '0', 2) === 0 && bccomp($amountQ1, '0', 2) > 0)
                                    <button type="button" wire:click="setDistribution('q1_only')" class="px-2.5 py-1.5 rounded-lg font-medium bg-indigo-600 text-white cursor-pointer">Solo Q1 (1–15)</button>
                                @else
                                    <button type="button" wire:click="setDistribution('q1_only')" class="px-2.5 py-1.5 rounded-lg font-medium text-zinc-300 hover:text-white cursor-pointer">Solo Q1 (1–15)</button>
                                @endif

                                @if ($splitMode === 'manual' && bccomp($amountQ1, '0', 2) === 0 && bccomp($amountQ2, '0', 2) > 0)
                                    <button type="button" wire:click="setDistribution('q2_only')" class="px-2.5 py-1.5 rounded-lg font-medium bg-indigo-600 text-white cursor-pointer">Solo Q2 (16–30)</button>
                                @else
                                    <button type="button" wire:click="setDistribution('q2_only')" class="px-2.5 py-1.5 rounded-lg font-medium text-zinc-300 hover:text-white cursor-pointer">Solo Q2 (16–30)</button>
                                @endif
                            </div>

                            @if ($totalAmount && is_numeric($totalAmount) && (float) $totalAmount > 0)
                                <span class="text-xs font-mono text-zinc-300 bg-zinc-950 px-2.5 py-1 rounded-lg border border-zinc-800 tabular-nums">
                                    Q1: <strong class="text-indigo-300">${{ number_format((float) $amountQ1, 2) }}</strong> · Q2: <strong class="text-indigo-300">${{ number_format((float) $amountQ2, 2) }}</strong>
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Unified Currency Converter (only one block, no duplicates) --}}
                    @php
                        $selectedAcc = $accounts->firstWhere('id', $accountId);
                        $showUnifiedConverter = $showCurrencyConverter || ($selectedAcc && $selectedAcc->currency_code !== 'USD');
                    @endphp
                    @if ($showUnifiedConverter)
                        <div class="p-3.5 bg-zinc-950/80 rounded-xl border border-zinc-800 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-zinc-300">
                                    {{ $selectedAcc && $selectedAcc->currency_code !== 'USD' ? "Tasa de cambio para {$selectedAcc->name} ({$selectedAcc->currency_code})" : 'Moneda y tasa de cambio' }}
                                </span>
                                <span class="text-[11px] text-indigo-300 font-mono tabular-nums">
                                    1 USD = {{ $this->getActiveExchangeRate() ? number_format((float) $this->getActiveExchangeRate(), 2) : 'N/D' }} {{ $currency !== 'USD' ? $currency : '' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                @foreach (['VES' => 'VES (Bolívares)', 'COP' => 'COP (Pesos)'] as $cCode => $cLabel)
                                    @if ($currency === $cCode)
                                        <button type="button" wire:click="$set('currency', '{{ $cCode }}')" class="py-2 px-2 rounded-xl text-xs font-semibold border min-h-[44px] border-indigo-500 bg-indigo-600 text-white cursor-pointer">
                                            {{ $cLabel }}
                                        </button>
                                    @else
                                        <button type="button" wire:click="$set('currency', '{{ $cCode }}')" class="py-2 px-2 rounded-xl text-xs font-semibold border min-h-[44px] border-zinc-700 bg-zinc-800 text-zinc-300 hover:text-white cursor-pointer">
                                            {{ $cLabel }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>

                            @if ($currency === 'VES')
                                @php
                                    $vesSources = [
                                        'bcv' => ['label' => 'BCV: ' . ($bcvQuote ? number_format((float) $bcvQuote, 2) : 'N/D'), 'active' => 'border-indigo-500 bg-indigo-600 text-white'],
                                        'paralelo' => ['label' => 'Paralelo: ' . ($paraleloQuote ? number_format((float) $paraleloQuote, 2) : 'N/D'), 'active' => 'border-amber-500 bg-amber-600 text-zinc-950'],
                                        'binance' => ['label' => 'P2P: ' . ($binanceVesQuote ? number_format((float) $binanceVesQuote, 2) : 'N/D'), 'active' => 'border-yellow-500 bg-yellow-600 text-zinc-950'],
                                        'manual' => ['label' => 'Manual', 'active' => 'border-indigo-500 bg-indigo-600 text-white'],
                                    ];
                                @endphp
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 text-xs">
                                    @foreach ($vesSources as $srcKey => $srcMeta)
                                        @if ($rateSource === $srcKey)
                                            <button type="button" wire:click="selectRateSource('{{ $srcKey }}')" class="py-2 px-1.5 rounded-lg border text-center font-semibold min-h-[44px] cursor-pointer {{ $srcMeta['active'] }}">
                                                {{ $srcMeta['label'] }}
                                            </button>
                                        @else
                                            <button type="button" wire:click="selectRateSource('{{ $srcKey }}')" class="py-2 px-1.5 rounded-lg border text-center font-semibold min-h-[44px] cursor-pointer border-zinc-700 bg-zinc-800 text-zinc-300 hover:text-white">
                                                {{ $srcMeta['label'] }}
                                            </button>
                                        @endif
                                    @endforeach
                                </div>
                            @elseif ($currency === 'COP')
                                @php
                                    $copSources = [
                                        'official' => ['label' => 'TRM: ' . ($copQuote ? number_format((float) $copQuote, 0) : 'N/D'), 'active' => 'border-indigo-500 bg-indigo-600 text-white'],
                                        'binance' => ['label' => 'P2P: ' . ($copBinanceQuote ? number_format((float) $copBinanceQuote, 0) : 'N/D'), 'active' => 'border-yellow-500 bg-yellow-600 text-zinc-950'],
                                        'manual' => ['label' => 'Manual', 'active' => 'border-indigo-500 bg-indigo-600 text-white'],
                                    ];
                                @endphp
                                <div class="grid grid-cols-3 gap-1.5 text-xs">
                                    @foreach ($copSources as $srcKey => $srcMeta)
                                        @if ($rateSource === $srcKey)
                                            <button type="button" wire:click="selectRateSource('{{ $srcKey }}')" class="py-2 px-1.5 rounded-lg border text-center font-semibold min-h-[44px] cursor-pointer {{ $srcMeta['active'] }}">
                                                {{ $srcMeta['label'] }}
                                            </button>
                                        @else
                                            <button type="button" wire:click="selectRateSource('{{ $srcKey }}')" class="py-2 px-1.5 rounded-lg border text-center font-semibold min-h-[44px] cursor-pointer border-zinc-700 bg-zinc-800 text-zinc-300 hover:text-white">
                                                {{ $srcMeta['label'] }}
                                            </button>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if ($rateSource === 'manual' && $currency !== 'USD')
                                <div>
                                    <label for="sheet-manual-quote" class="block text-[11px] text-zinc-400 mb-1">Tasa Manual (1 USD = ? {{ $currency }})</label>
                                    <x-input id="sheet-manual-quote" wire:model.live.debounce.250ms="manualQuote" type="number" step="0.01" placeholder="Ej: 950.00" />
                                </div>
                            @endif

                            @if ($currency !== 'USD')
                                <div>
                                    <label for="sheet-local-amount" class="block text-xs font-semibold text-zinc-300 mb-1">Monto en {{ $currency }}</label>
                                    <x-input id="sheet-local-amount" wire:model.live.debounce.250ms="localAmount" type="number" step="0.01" placeholder="Ej: 1500.00" />
                                </div>
                            @endif

                            @if ($selectedAcc && $selectedAcc->currency_code !== 'USD')
                                @php
                                    $activeRateVal = $this->getActiveExchangeRate();
                                @endphp
                                <div class="flex items-center justify-between text-xs bg-zinc-900/80 px-3 py-2 rounded-xl border border-zinc-800 font-mono tabular-nums">
                                    <span class="text-zinc-400 font-sans">Impacto estimado en cuenta:</span>
                                    <span class="font-bold text-emerald-400">
                                        @if ($totalAmount && is_numeric($totalAmount) && (float) $totalAmount > 0 && $activeRateVal && (float) $activeRateVal > 0)
                                            {{ number_format((float) bcmul((string) $totalAmount, (string) $activeRateVal, 2), 2) }} {{ $selectedAcc->currency_code }}
                                        @else
                                            0.00 {{ $selectedAcc->currency_code }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Account & Category --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="sheet-account" class="block text-xs font-semibold text-zinc-300 mb-1">Cuenta</label>
                            <select id="sheet-account" wire:model.live="accountId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                <option value="">Sin cuenta vinculada</option>
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($itemType === 'income')
                            <div>
                                <label for="sheet-income-cat" class="block text-xs font-semibold text-zinc-300 mb-1">Fuente de Ingreso</label>
                                <select id="sheet-income-cat" wire:model="incomeCategory" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                    <option value="salary">Sueldo (Remuneración Mensual)</option>
                                    <option value="side_projects">Side Projects (Emprendimientos)</option>
                                    <option value="investments">Inversiones (Rendimientos)</option>
                                </select>
                            </div>
                        @else
                            <div>
                                <label for="sheet-bucket" class="block text-xs font-semibold text-zinc-300 mb-1">Categoría / Bloque</label>
                                <select id="sheet-bucket" wire:model="bucketId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                    <option value="">Sin Bloque</option>
                                    @foreach ($buckets as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    {{-- Type & Recurring --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label for="sheet-type" class="block text-xs font-semibold text-zinc-300 mb-1">Tipo</label>
                            <select id="sheet-type" wire:model.live="itemType" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                <option value="expense">Gasto</option>
                                <option value="income">Ingreso</option>
                            </select>
                        </div>

                        <label for="isRecurring" class="flex items-center gap-2.5 pt-4 sm:pt-5 cursor-pointer min-h-[44px]">
                            <input type="checkbox" wire:model="isRecurring" id="isRecurring" class="w-4 h-4 rounded bg-zinc-800 border-zinc-700 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="text-xs text-zinc-300 select-none">{{ $itemType === 'income' ? 'Ingreso recurrente' : 'Gasto recurrente' }}</span>
                        </label>
                    </div>

                    {{-- Collapsible Advanced Options --}}
                    <div>
                        <button
                            type="button"
                            wire:click="$toggle('showAdvancedOptions')"
                            class="text-xs text-indigo-400 hover:text-indigo-300 transition-colors flex items-center gap-1.5 font-medium py-2 min-h-[44px] cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 {{ $showAdvancedOptions ? 'rotate-90' : '' }}" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                            </svg>
                            <span>{{ $showAdvancedOptions ? 'Ocultar ajustes manuales y deuda' : '+ Montos exactos Q1/Q2, deuda o justificación' }}</span>
                        </button>

                        @if ($showAdvancedOptions)
                            <div class="space-y-3 mt-1 p-3.5 bg-zinc-950/70 border border-zinc-800 rounded-xl">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="sheet-q1" class="block text-xs font-semibold text-zinc-300 mb-1">Q1 (1–15)</label>
                                        <x-input id="sheet-q1" name="amountQ1" wire:model.live.debounce.250ms="amountQ1" type="number" step="0.01" class="font-mono tabular-nums" />
                                    </div>
                                    <div>
                                        <label for="sheet-q2" class="block text-xs font-semibold text-zinc-300 mb-1">Q2 (16–30)</label>
                                        <x-input id="sheet-q2" name="amountQ2" wire:model.live.debounce.250ms="amountQ2" type="number" step="0.01" class="font-mono tabular-nums" />
                                    </div>
                                </div>

                                @if ($itemType === 'expense')
                                    <div>
                                        <label for="sheet-debt" class="block text-xs font-semibold text-zinc-300 mb-1">Vincular a Pasivo / Deuda</label>
                                        <select id="sheet-debt" wire:model="debtId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                            <option value="">Ninguno</option>
                                            @foreach ($debts as $d)
                                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="sheet-justification" class="block text-xs font-semibold text-zinc-300 mb-1">Justificación (si Ocio está bloqueado)</label>
                                        <x-input id="sheet-justification" name="justification" wire:model="justification" placeholder="Motivo excepcional..." />
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showItemModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            {{ $editingItemId ? 'Guardar Cambios' : 'Crear Partida' }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Configure Expense Groups Modal --}}
    <x-budget-buckets-modal
        :show="$showBucketsModal"
        :editable-buckets="$editableBuckets"
        :buckets-error="$bucketsError"
    />

    {{-- Bottom Navigation --}}
    <x-app-bottom-nav />
</div>
