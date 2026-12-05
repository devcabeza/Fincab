<div class="min-h-screen-safe flex flex-col w-full max-w-full">
    <x-app-header title="Fincab" active="dashboard">
        <x-slot:context>
            @if ($workspaces->count() > 1)
                <select
                    wire:change="switchWorkspace($event.target.value)"
                    aria-label="Seleccionar workspace"
                    class="bg-zinc-800 border border-zinc-700 text-white text-xs sm:text-sm rounded-xl px-3 py-2 min-h-[40px] outline-none focus:border-indigo-500 cursor-pointer"
                >
                    @foreach ($workspaces as $ws)
                        <option value="{{ $ws->id }}" @selected($ws->id === $selectedWorkspaceId)>{{ $ws->name }}</option>
                    @endforeach
                </select>
            @else
                <span class="hidden sm:inline-flex text-xs font-medium text-zinc-300 bg-zinc-800/80 px-2.5 py-1 rounded-lg border border-zinc-700/60 truncate">
                    {{ $currentWorkspace?->name }}
                </span>
            @endif
        </x-slot:context>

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

            <x-button wire:click="openQuickEntry" variant="primary" size="sm" class="min-h-[44px] px-3 sm:px-4">
                <span>+ Registro Rápido</span>
            </x-button>
        </x-slot:actions>
    </x-app-header>

    {{-- Main Container --}}
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 space-y-6">
        {{-- Feedback Toast / Alert --}}
        @if ($feedbackMessage)
            <x-alert variant="success" dismissible>
                <span>{{ $feedbackMessage }}</span>
            </x-alert>
        @endif

        {{-- Leisure Block Warning Banner --}}
        @if ($cashFlowSummary && $cashFlowSummary->isLeisureBlocked)
            <x-alert variant="warning">
                <div>
                    <div class="font-semibold text-amber-200">Bloqueo de Ocio activo</div>
                    <p class="text-xs sm:text-sm text-amber-100/80 mt-0.5">
                        Superaste el día 15 del mes y aún tienes cuotas de deuda de Q1 pendientes. El bloque de Ocio/Variables requiere justificación explícita o liquidar Q1 primero.
                    </p>
                </div>
            </x-alert>
        @endif

        {{-- Section 1: Quincena Operational Cockpit --}}
        @php
            $scopeTitle = match ($selectedQuincena) {
                'q1' => 'Primera Quincena (1–15)',
                'q2' => 'Segunda Quincena (16–fin)',
                default => 'Resumen del Mes Completo',
            };
            $freeIsNegative = bccomp($scopeFreeCash, '0', 2) < 0;
            $budgetIsNegative = bccomp($scopeBudgetBalance, '0', 2) < 0;
        @endphp

        <section aria-labelledby="quincena-cockpit-heading" class="rounded-2xl bg-zinc-900/85 border border-zinc-800 p-5 sm:p-6 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 id="quincena-cockpit-heading" class="text-xl sm:text-2xl font-bold text-white tracking-tight">
                            {{ $scopeTitle }}
                        </h1>
                        @if ($currentPeriod)
                            <span class="text-xs font-medium text-zinc-400 bg-zinc-800/80 border border-zinc-700/60 px-2.5 py-0.5 rounded-lg capitalize">
                                {{ $currentPeriod->period_start->translatedFormat('F Y') }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-zinc-400 mt-1">
                        Lo que falta por pagar en este corte y cuánto te queda libre real en cuentas.
                    </p>
                </div>

                {{-- Quincena Switcher + Secondary Period Tools --}}
                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center bg-zinc-950/80 border border-zinc-800 rounded-xl p-1 gap-1" role="group" aria-label="Selector de corte quincenal">
                        @foreach (['q1' => 'Q1 · 1–15', 'q2' => 'Q2 · 16–fin', 'all' => 'Mes'] as $qKey => $qLabel)
                            @if ($selectedQuincena === $qKey)
                                <button
                                    type="button"
                                    wire:click="switchQuincena('{{ $qKey }}')"
                                    class="px-3 py-2 rounded-lg text-xs font-semibold transition-colors min-h-[38px] cursor-pointer bg-indigo-600 text-white"
                                >
                                    {{ $qLabel }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="switchQuincena('{{ $qKey }}')"
                                    class="px-3 py-2 rounded-lg text-xs font-semibold transition-colors min-h-[38px] cursor-pointer text-zinc-400 hover:text-white hover:bg-zinc-800/70"
                                >
                                    {{ $qLabel }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    <x-button wire:click="recalculateWaterfall" variant="neutral" size="sm" class="min-h-[44px] bg-zinc-800 hover:bg-zinc-700 text-zinc-100 border border-zinc-700">
                        Recalcular
                    </x-button>

                    <x-button wire:click="$toggle('showCloneModal')" variant="neutral" size="sm" class="min-h-[44px] bg-zinc-800 hover:bg-zinc-700 text-zinc-100 border border-zinc-700">
                        Clonar Mes
                    </x-button>
                </div>
            </div>

            {{-- 4-Metric Hairline Strip --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-px bg-zinc-800/90 rounded-xl overflow-hidden border border-zinc-800">
                {{-- 1. Libre Real en Caja --}}
                <div class="bg-zinc-950/80 p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-zinc-400">Libre real tras pendientes</span>
                        @if ($freeIsNegative)
                            <x-badge variant="danger" size="xs">Déficit</x-badge>
                        @else
                            <x-badge variant="success" size="xs">Cubierto</x-badge>
                        @endif
                    </div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums tracking-tight {{ $freeIsNegative ? 'text-rose-400' : 'text-emerald-400' }}">
                        ${{ number_format((float) $scopeFreeCash, 2) }}
                    </div>
                    <div class="text-xs text-zinc-400 font-mono tabular-nums">
                        Caja ${{ number_format((float) $totalLiquidCash, 2) }} − Pend. ${{ number_format((float) $scopePendingExpenses, 2) }}
                    </div>
                </div>

                {{-- 2. Falta por Pagar --}}
                <div class="bg-zinc-950/80 p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-zinc-400">Falta por pagar</span>
                        <span class="text-xs font-mono tabular-nums text-zinc-400">{{ $scopePendingCount }} {{ $scopePendingCount === 1 ? 'ítem' : 'ítems' }}</span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums tracking-tight {{ bccomp($scopePendingExpenses, '0', 2) > 0 ? 'text-amber-300' : 'text-emerald-400' }}">
                        ${{ number_format((float) $scopePendingExpenses, 2) }}
                    </div>
                    <div class="text-xs text-zinc-400">
                        Compromisos aún en estado pendiente
                    </div>
                </div>

                {{-- 3. Ya Pagado --}}
                <div class="bg-zinc-950/80 p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-zinc-400">Ya pagado</span>
                        <span class="text-xs font-mono tabular-nums text-indigo-300">{{ number_format($scopeCoveragePercent, 0) }}%</span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums tracking-tight text-white">
                        ${{ number_format((float) $scopePaidExpenses, 2) }}
                    </div>
                    <div class="text-xs text-zinc-400 font-mono tabular-nums">
                        De ${{ number_format((float) $scopeCommittedExpenses, 2) }} comprometidos
                    </div>
                </div>

                {{-- 4. Balance del Corte (Ingresos vs Gastos) --}}
                <div class="bg-zinc-950/80 p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-zinc-400">Balance del corte</span>
                        <span class="text-xs text-zinc-400 font-mono tabular-nums">Ingr. ${{ number_format((float) $scopeIncomePlanned, 2) }}</span>
                    </div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums tracking-tight {{ $budgetIsNegative ? 'text-rose-400' : 'text-zinc-100' }}">
                        ${{ number_format((float) $scopeBudgetBalance, 2) }}
                    </div>
                    <div class="text-xs text-zinc-400">
                        Ingresos planificados menos gastos
                    </div>
                </div>
            </div>

            {{-- Quincena Coverage Progress Bar --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-xs text-zinc-400">
                    <span>Ejecución de pagos del corte</span>
                    <span class="font-mono tabular-nums text-zinc-300">
                        ${{ number_format((float) $scopePaidExpenses, 2) }} pagados · ${{ number_format((float) $scopePendingExpenses, 2) }} pendientes
                    </span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-zinc-800 overflow-hidden">
                    <div
                        class="h-2.5 rounded-full bg-emerald-500 transition-all duration-300"
                        style="width: {{ $scopeCoveragePercent }}%"
                    ></div>
                </div>
            </div>
        </section>

        {{-- Section 1.5: Visual Explanatory Charts (Chart.js) --}}
        <section aria-labelledby="charts-heading" class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <h2 id="charts-heading" class="text-lg font-bold text-white">Analítica Visual del Mes</h2>
                    <p class="text-xs text-zinc-400">Lectura rápida de tus grupos, quincenas y tendencia mensual en tiempo real.</p>
                </div>
            </div>

            <div id="dashboard-charts-payload" class="hidden" data-charts="{{ json_encode($chartData, JSON_THROW_ON_ERROR) }}"></div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                {{-- Chart 1: Groups Distribution vs Budget --}}
                <div class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 flex flex-col gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-white">Distribución por Grupos</h3>
                        <p class="text-xs text-zinc-400 mt-0.5">{{ $chartData['groups']['summaryText'] }}</p>
                    </div>
                    <div wire:ignore class="relative h-60 w-full">
                        <canvas id="chart-groups" aria-label="Gráfico de distribución por grupos"></canvas>
                    </div>
                </div>

                {{-- Chart 2: Q1 vs Q2 Comparison --}}
                <div class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 flex flex-col gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-white">Radiografía Q1 vs. Q2</h3>
                        <p class="text-xs text-zinc-400 mt-0.5">{{ $chartData['quincenaFlow']['summaryText'] }}</p>
                    </div>
                    <div wire:ignore class="relative h-60 w-full">
                        <canvas id="chart-quincena" aria-label="Gráfico comparativo de primera y segunda quincena"></canvas>
                    </div>
                </div>

                {{-- Chart 3: Multi-Month Trend --}}
                <div class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 flex flex-col gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-white">Evolución Mensual</h3>
                        <p class="text-xs text-zinc-400 mt-0.5">{{ $chartData['monthlyTrend']['summaryText'] }}</p>
                    </div>
                    <div wire:ignore class="relative h-60 w-full">
                        <canvas id="chart-monthly" aria-label="Gráfico de evolución mensual de ingresos y gastos"></canvas>
                    </div>
                </div>
            </div>
        </section>

        {{-- Global Liquidity & Capital Audit Strip --}}
        <livewire:budget.global-liquidity-banner :workspace-id="$selectedWorkspaceId" :period-id="$selectedPeriodId" wire:key="dashboard-global-liquidity-banner-{{ $selectedPeriodId }}" />

        {{-- Section 2: Masonry Operational Grid (Cola de Pagos, Últimos Movimientos, Caja por Cuenta, Termómetro de Deuda) --}}
        <div class="columns-1 lg:columns-2 gap-6">
            {{-- Card 1: Actionable Quincena Queue --}}
            <section aria-labelledby="queue-heading" class="inline-block w-full break-inside-avoid mb-6 rounded-2xl bg-zinc-900/75 border border-zinc-800 overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-zinc-800 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="queue-heading" class="text-base sm:text-lg font-bold text-white">
                            Cola de Pagos · {{ $selectedQuincena === 'all' ? 'Mes' : strtoupper($selectedQuincena) }}
                        </h2>
                        <p class="text-xs text-zinc-400">Marca cada pago con un toque para descontarlo de tu caja y actualizar tus saldos.</p>
                    </div>

                    <div class="inline-flex items-center bg-zinc-950/80 border border-zinc-800 rounded-xl p-1 gap-1 shrink-0" role="group" aria-label="Filtrar cola de pagos">
                        @if ($queueFilter === 'pending')
                            <button type="button" wire:click="setQueueFilter('pending')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] whitespace-nowrap shrink-0 cursor-pointer bg-amber-500/20 text-amber-200 border border-amber-500/30">
                                Pendientes ({{ $scopePendingCount }})
                            </button>
                        @else
                            <button type="button" wire:click="setQueueFilter('pending')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] whitespace-nowrap shrink-0 cursor-pointer text-zinc-400 hover:text-white transition-colors">
                                Pendientes ({{ $scopePendingCount }})
                            </button>
                        @endif

                        @if ($queueFilter === 'paid')
                            <button type="button" wire:click="setQueueFilter('paid')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] whitespace-nowrap shrink-0 cursor-pointer bg-emerald-500/20 text-emerald-200 border border-emerald-500/30">
                                Pagados ({{ $scopePaidCount }})
                            </button>
                        @else
                            <button type="button" wire:click="setQueueFilter('paid')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] whitespace-nowrap shrink-0 cursor-pointer text-zinc-400 hover:text-white transition-colors">
                                Pagados ({{ $scopePaidCount }})
                            </button>
                        @endif

                        @if ($queueFilter === 'all')
                            <button type="button" wire:click="setQueueFilter('all')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] whitespace-nowrap shrink-0 cursor-pointer bg-zinc-800 text-white">
                                Todos
                            </button>
                        @else
                            <button type="button" wire:click="setQueueFilter('all')" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold min-h-[36px] whitespace-nowrap shrink-0 cursor-pointer text-zinc-400 hover:text-white transition-colors">
                                Todos
                            </button>
                        @endif
                    </div>
                </div>

                @php
                    $filteredQueue = $quincenaItems->filter(function (array $item) use ($queueFilter): bool {
                        if ($queueFilter === 'all') {
                            return true;
                        }

                        return $item['status'] === $queueFilter;
                    });
                @endphp

                <div class="divide-y divide-zinc-800/80">
                    @forelse ($filteredQueue as $item)
                        <div wire:key="queue-item-{{ $item['id'] }}" class="px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-zinc-800/30 transition-colors">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-2 h-2 rounded-full shrink-0 {{ $item['status'] === 'paid' ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                                    <span class="font-semibold text-sm text-white truncate">{{ $item['title'] }}</span>
                                    @if ($item['is_protected'])
                                        <x-badge variant="warning" size="xs">Mínimo deuda</x-badge>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-zinc-400 pl-4">
                                    <span>{{ $item['bucket_name'] }}</span>
                                    @if ($item['account_name'])
                                        <span class="text-zinc-600">·</span>
                                        <span>{{ $item['account_name'] }}</span>
                                    @endif
                                    @if ($item['debt_name'])
                                        <span class="text-zinc-600">·</span>
                                        <span class="text-rose-300">{{ $item['debt_name'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="text-sm sm:text-base font-bold font-mono tabular-nums {{ $item['status'] === 'paid' ? 'text-zinc-400 line-through' : 'text-white' }}">
                                    ${{ number_format((float) $item['amount'], 2) }}
                                </span>

                                @if ($item['status'] === 'pending')
                                    <button
                                        type="button"
                                        wire:click="toggleItemStatus({{ $item['id'] }})"
                                        wire:loading.attr="disabled"
                                        class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white min-h-[44px] transition-colors cursor-pointer active:scale-95"
                                    >
                                        Pagar
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="toggleItemStatus({{ $item['id'] }})"
                                        wire:loading.attr="disabled"
                                        title="Devolver a pendiente"
                                        class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-emerald-300 border border-emerald-500/30 min-h-[44px] transition-colors cursor-pointer active:scale-95"
                                    >
                                        Pagado ✓
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center space-y-3">
                            <p class="text-sm font-medium text-zinc-300">
                                @if ($queueFilter === 'pending')
                                    No tienes pagos pendientes en {{ $selectedQuincena === 'all' ? 'este período' : strtoupper($selectedQuincena) }}.
                                @else
                                    No hay partidas registradas para este filtro.
                                @endif
                            </p>
                            <div class="flex flex-wrap justify-center gap-2">
                                <x-button wire:click="openQuickEntry" variant="primary" size="sm" class="min-h-[44px]">
                                    + Registrar movimiento
                                </x-button>
                                <x-button href="{{ route('budget.sheet') }}" variant="neutral" size="sm" class="min-h-[44px] bg-zinc-800 hover:bg-zinc-700 text-zinc-200">
                                    Ir a Hoja Presupuestaria
                                </x-button>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Card 2: Recent Transactions --}}
            <section aria-labelledby="recent-activity-heading" class="inline-block w-full break-inside-avoid mb-6 rounded-2xl bg-zinc-900/75 border border-zinc-800 overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-zinc-800 flex items-center justify-between">
                    <div>
                        <h2 id="recent-activity-heading" class="text-base font-bold text-white">Últimos Movimientos</h2>
                        <p class="text-xs text-zinc-400">Registro reciente en tus cuentas</p>
                    </div>
                </div>

                <div class="divide-y divide-zinc-800/80">
                    @forelse ($recentTransactions as $tx)
                        @php
                            $txLabel = $tx->notes ?: ($tx->budgetItem?->title ?: ($tx->debt?->name ?: 'Movimiento'));
                            $isIncome = $tx->transaction_type === 'income';
                        @endphp
                        <div class="px-4 sm:px-5 py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-white truncate">{{ $txLabel }}</div>
                                <div class="text-xs text-zinc-400 flex items-center gap-2">
                                    <span>{{ $tx->account?->name ?? 'Sin cuenta' }}</span>
                                    @if ($tx->occurred_at)
                                        <span class="text-zinc-600">·</span>
                                        <span>{{ $tx->occurred_at->format('d/m H:i') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="text-right shrink-0 font-mono tabular-nums">
                                <div class="text-sm font-bold {{ $isIncome ? 'text-emerald-400' : 'text-rose-400' }}">
                                    {{ $isIncome ? '+' : '-' }}${{ number_format((float) $tx->amount_usd, 2) }}
                                </div>
                                @if ($tx->currency_code !== 'USD')
                                    <div class="text-[11px] text-zinc-400">
                                        {{ number_format((float) $tx->amount_original, 2) }} {{ $tx->currency_code }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-5 text-center text-xs text-zinc-400">
                            Aún no hay movimientos ejecutados en este workspace.
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Card 3: Multi-Currency Accounts Summary --}}
            <section aria-labelledby="accounts-heading" class="inline-block w-full break-inside-avoid mb-6 rounded-2xl bg-zinc-900/75 border border-zinc-800 overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-zinc-800 flex items-center justify-between gap-3">
                        <div>
                            <h2 id="accounts-heading" class="text-base font-bold text-white">Caja por Cuenta</h2>
                            <p class="text-xs text-zinc-400">Saldos reales en USD, VES y COP</p>
                        </div>
                        <div class="text-right">
                            <div class="text-base font-bold font-mono tabular-nums text-emerald-400">
                                ${{ number_format((float) $totalLiquidCash, 2) }}
                            </div>
                            <a href="{{ route('budget.accounts') }}" class="text-xs font-medium text-indigo-400 hover:text-indigo-300">
                                Gestionar cuentas →
                            </a>
                        </div>
                    </div>

                    <div class="divide-y divide-zinc-800/80">
                        @forelse ($accountSummaries as $acc)
                            <div class="px-4 sm:px-5 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-medium text-sm text-white truncate">{{ $acc['name'] }}</span>
                                        <x-badge variant="neutral" size="xs" class="bg-zinc-800 text-zinc-300">{{ $acc['currency'] }}</x-badge>
                                    </div>
                                    @if ($acc['currency'] !== 'USD')
                                        <div class="text-xs text-zinc-400 font-mono tabular-nums mt-0.5">
                                            {{ number_format((float) $acc['native_balance'], 2) }} {{ $acc['currency'] }}
                                        </div>
                                    @endif
                                </div>

                                <div class="text-right shrink-0 font-mono tabular-nums">
                                    <div class="text-sm font-bold text-white">
                                        ${{ number_format((float) $acc['usd_balance'], 2) }}
                                    </div>
                                    @if ($acc['currency'] !== 'USD')
                                        <div class="text-[11px] text-zinc-400">equiv. USD</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-5 text-center text-xs text-zinc-400 space-y-2">
                                <p>Aún no tienes cuentas registradas.</p>
                                <a href="{{ route('budget.accounts') }}" class="inline-flex items-center text-indigo-400 hover:text-indigo-300 font-semibold">
                                    Agregar cuenta →
                                </a>
                            </div>
                        @endforelse
                    </div>
                </section>

            {{-- Card 4: Compact Debt Thermometer --}}
            <section aria-labelledby="debt-thermometer-heading" class="inline-block w-full break-inside-avoid mb-6 rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 sm:p-5 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 id="debt-thermometer-heading" class="text-base font-bold text-white">Termómetro de Deuda</h2>
                            <p class="text-xs text-zinc-400">
                                Estrategia: <span class="text-zinc-200 font-medium">{{ $debtStrategy->value === 'snowball' ? 'Bola de Nieve' : 'Avalancha' }}</span>
                            </p>
                        </div>
                        <a href="{{ route('budget.debts') }}" class="text-xs font-medium text-indigo-400 hover:text-indigo-300 shrink-0">
                            Centro de Deudas →
                        </a>
                    </div>

                    <div class="flex items-baseline justify-between gap-3">
                        <div class="text-2xl sm:text-3xl font-extrabold font-mono tabular-nums text-white">
                            ${{ number_format((float) $totalCurrentDebt, 2) }}
                        </div>
                        <div class="text-xs text-zinc-400 font-mono tabular-nums">
                            Inicial: ${{ number_format((float) $totalInitialDebt, 2) }} · <span class="text-emerald-400 font-semibold">{{ $debtProgressPercent }}%</span>
                        </div>
                    </div>

                    <div class="w-full bg-zinc-800 rounded-full h-2.5 overflow-hidden">
                        <div
                            class="bg-indigo-500 h-2.5 rounded-full transition-all duration-500"
                            style="width: {{ min(100, $debtProgressPercent) }}%"
                        ></div>
                    </div>

                    <div class="divide-y divide-zinc-800/80 border-t border-zinc-800/80 pt-1">
                        @forelse ($debts as $debt)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-white truncate">{{ $debt->name }}</span>
                                        @if ($focusDebtId === $debt->id)
                                            <x-badge variant="primary" size="xs">Foco</x-badge>
                                        @endif
                                    </div>
                                    <div class="text-xs text-zinc-400 font-mono tabular-nums">
                                        {{ number_format((float) $debt->annual_interest_rate, 1) }}% anual · Mín. ${{ number_format((float) $debt->minimum_payment, 2) }}
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="text-sm font-bold font-mono tabular-nums text-white">
                                        ${{ number_format((float) $debt->current_balance, 2) }}
                                    </div>
                                    <div class="text-[11px] text-zinc-400 font-mono">{{ $debt->currency_code }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-zinc-400">
                                No hay deudas activas en este workspace.
                            </div>
                        @endforelse
                    </div>
                </section>
        </div>

        {{-- Section 3: Waterfall Groups (Responsive Auto-Fit Cards) --}}
        <section aria-labelledby="waterfall-heading" class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                <div>
                    <h2 id="waterfall-heading" class="text-lg font-bold text-white">Cascada Presupuestaria por Grupos</h2>
                    <p class="text-xs text-zinc-400">Esenciales y Deudas se cubren primero; el excedente se asigna por porcentaje a tus grupos.</p>
                </div>
                <div class="flex items-center gap-3">
                    <x-button wire:click="openBucketsModal" variant="neutral" size="xs" class="min-h-[36px] bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700">
                        <span>Configurar Grupos</span>
                    </x-button>
                    <a href="{{ route('budget.sheet') }}" class="text-xs font-semibold text-indigo-400 hover:text-indigo-300">
                        Abrir Hoja Completa →
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:[grid-template-columns:repeat(auto-fit,minmax(240px,1fr))] gap-4">
                @foreach ($bucketsWithProgress as $b)
                    @php
                        $barColor = match (true) {
                            $b['is_blocked'] => 'bg-amber-500',
                            $b['over_limit'] || $b['percent'] >= 100 => 'bg-rose-500',
                            $b['percent'] >= 85 => 'bg-amber-500',
                            default => 'bg-emerald-500',
                        };
                    @endphp
                    <div class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-sm text-white truncate">{{ $b['name'] }}</span>
                                    @if (($b['allocation_percent'] ?? 0) > 0)
                                        <span class="text-[11px] font-mono text-indigo-300 shrink-0 tabular-nums">{{ rtrim(rtrim(number_format((float) $b['allocation_percent'], 2, '.', ''), '0'), '.') }}%</span>
                                    @endif
                                </div>
                                <div class="text-xs font-mono tabular-nums mt-0.5 {{ bccomp($b['remaining'], '0', 2) < 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                                    Disponible: ${{ number_format((float) $b['remaining'], 2) }}
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="openQuickEntry({{ $b['id'] }})"
                                aria-label="Registrar en {{ $b['name'] }}"
                                title="Registrar en {{ $b['name'] }}"
                                class="w-9 h-9 min-h-[44px] min-w-[44px] rounded-xl bg-zinc-800 hover:bg-indigo-600 text-zinc-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                            </button>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs font-mono tabular-nums text-zinc-400">
                                <span>${{ number_format((float) $b['spent'], 2) }} / ${{ number_format((float) $b['limit'], 2) }}</span>
                                <span>{{ number_format($b['percent'], 0) }}%</span>
                            </div>

                            <div class="w-full bg-zinc-800 rounded-full h-2 overflow-hidden">
                                <div class="{{ $barColor }} h-2 rounded-full transition-all duration-300" style="width: {{ $b['percent'] }}%"></div>
                            </div>

                            <div class="flex items-center justify-between text-[11px] text-zinc-400 pt-0.5">
                                <span class="font-mono tabular-nums">Pagado ${{ number_format((float) $b['paid'], 2) }}</span>
                                @if ($b['is_blocked'])
                                    <span class="text-amber-300 font-semibold">Bloqueado</span>
                                @elseif ($b['over_limit'])
                                    <span class="text-rose-400 font-semibold">Excedido</span>
                                @else
                                    <span class="font-mono tabular-nums">Pend. ${{ number_format((float) $b['pending'], 2) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Quick Entry Modal --}}
    @if ($showQuickEntryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto">
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-lg w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">Registro Rápido</h3>
                    <button
                        type="button"
                        wire:click="$toggle('showQuickEntryModal')"
                        class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Cerrar modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveQuickEntry" class="space-y-4">
                    {{-- Type & Status Row --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <span class="block text-xs font-semibold text-zinc-300 mb-1.5">Tipo</span>
                            <div class="grid grid-cols-2 gap-1 bg-zinc-950 p-1 rounded-xl border border-zinc-800">
                                @if ($quickItemType === 'expense')
                                    <button
                                        type="button"
                                        wire:click="$set('quickItemType', 'expense')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer bg-rose-600 text-white"
                                    >
                                        Gasto
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="$set('quickItemType', 'income')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer text-zinc-400 hover:text-white"
                                    >
                                        Ingreso
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="$set('quickItemType', 'expense')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer text-zinc-400 hover:text-white"
                                    >
                                        Gasto
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="$set('quickItemType', 'income')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer bg-emerald-600 text-white"
                                    >
                                        Ingreso
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-zinc-300 mb-1.5">Estado</span>
                            <div class="grid grid-cols-2 gap-1 bg-zinc-950 p-1 rounded-xl border border-zinc-800">
                                @if ($quickStatus === 'paid')
                                    <button
                                        type="button"
                                        wire:click="$set('quickStatus', 'paid')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer bg-indigo-600 text-white"
                                    >
                                        Pagado
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="$set('quickStatus', 'pending')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer text-zinc-400 hover:text-white"
                                    >
                                        Pendiente
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="$set('quickStatus', 'paid')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer text-zinc-400 hover:text-white"
                                    >
                                        Pagado
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="$set('quickStatus', 'pending')"
                                        class="py-2 rounded-lg text-xs font-semibold min-h-[38px] cursor-pointer bg-amber-600 text-zinc-950"
                                    >
                                        Pendiente
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Title --}}
                    <div>
                        <label for="quickTitle" class="block text-xs font-semibold text-zinc-300 mb-1">Concepto</label>
                        <x-input id="quickTitle" name="quickTitle" wire:model="quickTitle" placeholder="Ej: Supermercado, cuota o ingreso extra" />
                    </div>

                    {{-- Unified Currency & Exchange Rate Block --}}
                    <div class="p-3.5 bg-zinc-950/70 border border-zinc-800 rounded-xl space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-zinc-300">Moneda</span>
                            <div class="flex items-center gap-1 bg-zinc-900 p-0.5 rounded-lg border border-zinc-800">
                                @foreach (['USD' => '$ USD', 'VES' => 'Bs VES', 'COP' => '$ COP'] as $code => $label)
                                    @if ($quickCurrency === $code)
                                        <button
                                            type="button"
                                            wire:click="$set('quickCurrency', '{{ $code }}')"
                                            class="px-2.5 py-1.5 rounded-md text-xs font-semibold min-h-[36px] cursor-pointer transition-colors bg-indigo-600 text-white"
                                        >
                                            {{ $label }}
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="$set('quickCurrency', '{{ $code }}')"
                                            class="px-2.5 py-1.5 rounded-md text-xs font-semibold min-h-[36px] cursor-pointer transition-colors text-zinc-400 hover:text-white"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        @if ($quickCurrency !== 'USD')
                            <div class="pt-2.5 border-t border-zinc-800/80 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-zinc-400">Tasa aplicada</span>
                                    <span class="text-xs font-mono tabular-nums text-indigo-300">
                                        1 USD = {{ $this->getQuickExchangeRate() ? number_format((float) $this->getQuickExchangeRate(), 2) : 'N/D' }} {{ $quickCurrency }}
                                    </span>
                                </div>

                                <div class="grid {{ $quickCurrency === 'VES' ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3' }} gap-1.5">
                                    @if ($quickCurrency === 'VES')
                                        <button
                                            type="button"
                                            wire:click="selectQuickRateSource('bcv')"
                                            class="px-2.5 py-2 rounded-lg text-left border transition-colors min-h-[44px] cursor-pointer {{ $quickRateSource === 'bcv' ? 'bg-indigo-950/80 border-indigo-500 text-white font-semibold' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:text-white' }}"
                                        >
                                            <div class="text-[11px]">BCV</div>
                                            <div class="font-mono tabular-nums text-xs">{{ $latestBcv ? number_format((float) $latestBcv, 2) : 'N/D' }}</div>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="selectQuickRateSource('paralelo')"
                                            class="px-2.5 py-2 rounded-lg text-left border transition-colors min-h-[44px] cursor-pointer {{ $quickRateSource === 'paralelo' ? 'bg-indigo-950/80 border-indigo-500 text-white font-semibold' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:text-white' }}"
                                        >
                                            <div class="text-[11px]">Paralelo</div>
                                            <div class="font-mono tabular-nums text-xs">{{ $latestParalelo ? number_format((float) $latestParalelo, 2) : 'N/D' }}</div>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="selectQuickRateSource('binance')"
                                            class="px-2.5 py-2 rounded-lg text-left border transition-colors min-h-[44px] cursor-pointer {{ $quickRateSource === 'binance' ? 'bg-indigo-950/80 border-indigo-500 text-white font-semibold' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:text-white' }}"
                                        >
                                            <div class="text-[11px]">Binance</div>
                                            <div class="font-mono tabular-nums text-xs">{{ $latestBinanceVes ? number_format((float) $latestBinanceVes, 2) : 'N/D' }}</div>
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="selectQuickRateSource('official')"
                                            class="px-2.5 py-2 rounded-lg text-left border transition-colors min-h-[44px] cursor-pointer {{ $quickRateSource === 'official' ? 'bg-indigo-950/80 border-indigo-500 text-white font-semibold' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:text-white' }}"
                                        >
                                            <div class="text-[11px]">TRM Oficial</div>
                                            <div class="font-mono tabular-nums text-xs">{{ $latestCop ? number_format((float) $latestCop, 0) : 'N/D' }}</div>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="selectQuickRateSource('binance')"
                                            class="px-2.5 py-2 rounded-lg text-left border transition-colors min-h-[44px] cursor-pointer {{ $quickRateSource === 'binance' ? 'bg-indigo-950/80 border-indigo-500 text-white font-semibold' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:text-white' }}"
                                        >
                                            <div class="text-[11px]">Binance</div>
                                            <div class="font-mono tabular-nums text-xs">{{ $latestCopBinance ? number_format((float) $latestCopBinance, 0) : 'N/D' }}</div>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="selectQuickRateSource('manual')"
                                        class="px-2.5 py-2 rounded-lg text-left border transition-colors min-h-[44px] cursor-pointer {{ $quickRateSource === 'manual' ? 'bg-indigo-950/80 border-indigo-500 text-white font-semibold' : 'bg-zinc-900 border-zinc-800 text-zinc-400 hover:text-white' }}"
                                    >
                                        <div class="text-[11px]">Manual</div>
                                        <div class="text-xs">Propia</div>
                                    </button>
                                </div>

                                @if ($quickRateSource === 'manual')
                                    <div>
                                        <label for="quickManualQuote" class="block text-xs text-zinc-400 mb-1">Tasa manual (1 USD = ? {{ $quickCurrency }})</label>
                                        <x-input id="quickManualQuote" wire:model.live.debounce.250ms="quickManualQuote" type="number" step="0.01" placeholder="Ej: 920.00" />
                                    </div>
                                @endif

                                <div>
                                    <label for="quickLocalAmount" class="block text-xs text-zinc-400 mb-1">Monto en {{ $quickCurrency }}</label>
                                    <x-input id="quickLocalAmount" wire:model.live="quickLocalAmount" type="number" step="0.01" placeholder="Ej: 500.00" />
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Amount USD & Quincena Split --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="quickAmount" class="block text-xs font-semibold text-zinc-300 mb-1">
                                Monto USD {{ $quickCurrency !== 'USD' ? '(auto)' : '' }}
                            </label>
                            <x-input id="quickAmount" name="quickAmount" wire:model="quickAmount" type="number" step="0.01" placeholder="0.00" />
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-zinc-300 mb-1">Quincena</span>
                            <div class="grid grid-cols-3 gap-1 bg-zinc-950 p-1 rounded-xl border border-zinc-800 min-h-[44px]">
                                @foreach (['q1' => 'Q1', 'q2' => 'Q2', 'equal' => '50/50'] as $splitKey => $splitLabel)
                                    @if ($quickSplitMode === $splitKey)
                                        <button
                                            type="button"
                                            wire:click="$set('quickSplitMode', '{{ $splitKey }}')"
                                            class="rounded-lg text-xs font-semibold cursor-pointer bg-indigo-600 text-white"
                                        >
                                            {{ $splitLabel }}
                                        </button>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="$set('quickSplitMode', '{{ $splitKey }}')"
                                            class="rounded-lg text-xs font-semibold cursor-pointer text-zinc-400 hover:text-white"
                                        >
                                            {{ $splitLabel }}
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Account & Bucket --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="quickAccountId" class="block text-xs font-semibold text-zinc-300 mb-1">Cuenta</label>
                            <select id="quickAccountId" wire:model.live="quickAccountId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                <option value="">Sin cuenta vinculada</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->currency_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($quickItemType === 'expense')
                            <div>
                                <label for="quickBucketId" class="block text-xs font-semibold text-zinc-300 mb-1">Bloque de Cascada</label>
                                <select id="quickBucketId" wire:model="quickBucketId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                    <option value="">General / Sin bloque</option>
                                    @foreach ($periodBuckets as $bucket)
                                        <option value="{{ $bucket->id }}">{{ $bucket->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    @if ($quickItemType === 'expense' && $debts->isNotEmpty())
                        <div>
                            <label for="quickDebtId" class="block text-xs font-semibold text-zinc-300 mb-1">Vincular a Deuda (Opcional)</label>
                            <select id="quickDebtId" wire:model="quickDebtId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                                <option value="">Ninguna</option>
                                @foreach ($debts as $debt)
                                    <option value="{{ $debt->id }}">{{ $debt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($cashFlowSummary && $cashFlowSummary->isLeisureBlocked && $quickItemType === 'expense')
                        <div>
                            <label for="quickJustification" class="block text-xs font-semibold text-amber-300 mb-1">Justificación (si usas Ocio con Q1 pendiente)</label>
                            <x-input id="quickJustification" wire:model="quickJustification" placeholder="Motivo excepcional del gasto" />
                        </div>
                    @endif

                    <label for="quickIsRecurring" class="flex items-center gap-2.5 pt-1 cursor-pointer min-h-[44px]">
                        <input type="checkbox" wire:model="quickIsRecurring" id="quickIsRecurring" class="rounded bg-zinc-800 border-zinc-700 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        <span class="text-xs text-zinc-300">Marcar como recurrente (se clona cada mes)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2 border-t border-zinc-800">
                        <x-button wire:click="$toggle('showQuickEntryModal')" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Guardar
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Clone Month Modal --}}
    @if ($showCloneModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">Apertura y Clonación de Mes</h3>
                    <button
                        type="button"
                        wire:click="$toggle('showCloneModal')"
                        class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Cerrar modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <p class="text-xs text-zinc-400 leading-relaxed">
                    Copia únicamente las partidas recurrentes, reinicia estados a Pendiente y limpia montos de ocio/variables a $0.00.
                </p>

                <form wire:submit="cloneMonth" class="space-y-3">
                    <div>
                        <label for="cloneTargetPeriod" class="block text-xs font-semibold text-zinc-300 mb-1">Fecha de inicio del nuevo mes</label>
                        <x-input id="cloneTargetPeriod" name="cloneTargetPeriod" wire:model="cloneTargetPeriod" type="date" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button wire:click="$toggle('showCloneModal')" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Clonar Período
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
