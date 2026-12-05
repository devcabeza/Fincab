@php
    use App\Livewire\Budget\DebtManagerView;
@endphp
<div class="min-h-screen-safe flex flex-col w-full max-w-full">
    <x-app-header title="Centro de Deudas" active="debts">
        <x-slot:actions>
            <x-button wire:click="openDebtModal" variant="primary" size="sm" class="min-h-[44px] px-3 sm:px-4">
                <span>+ Nuevo Pasivo</span>
            </x-button>
        </x-slot:actions>
    </x-app-header>

    {{-- Main Container --}}
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 space-y-6">
        @if ($feedbackMessage)
            <div wire:key="debt-feedback-{{ md5($feedbackMessage) }}">
                <x-alert variant="success" dismissible>
                    <span>{{ $feedbackMessage }}</span>
                </x-alert>
            </div>
        @endif

        {{-- Global Liquidity & Capital Banner --}}
        <livewire:budget.global-liquidity-banner :workspace-id="$selectedWorkspaceId" :period-id="$selectedPeriodId" wire:key="debts-global-liquidity-banner" />

        {{-- Strategy Selector & Simulator Bar --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            {{-- Strategy Selector --}}
            <section aria-labelledby="strategy-heading" class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-5 space-y-3">
                <div>
                    <h2 id="strategy-heading" class="text-base font-bold text-white">Estrategia Activa de Priorización</h2>
                    <p class="text-xs text-zinc-400 mt-0.5">
                        Define qué deuda recibe primero los abonos extraordinarios y el acelerador de cascada.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                    @if ($activeStrategy === 'avalanche')
                        <button
                            type="button"
                            wire:click="switchStrategy('avalanche')"
                            class="p-3.5 rounded-xl border text-left transition-colors min-h-[44px] cursor-pointer bg-indigo-950/70 border-indigo-500 text-white"
                        >
                            <div class="font-bold text-sm text-indigo-200">Avalancha</div>
                            <div class="text-xs text-indigo-200/80 mt-1">Mayor tasa de interés primero (menor costo financiero).</div>
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="switchStrategy('avalanche')"
                            class="p-3.5 rounded-xl border text-left transition-colors min-h-[44px] cursor-pointer bg-zinc-950/60 border-zinc-800 text-zinc-300 hover:bg-zinc-800/60 hover:text-white"
                        >
                            <div class="font-bold text-sm text-white">Avalancha</div>
                            <div class="text-xs text-zinc-400 mt-1">Mayor tasa de interés primero (menor costo financiero).</div>
                        </button>
                    @endif

                    @if ($activeStrategy === 'snowball')
                        <button
                            type="button"
                            wire:click="switchStrategy('snowball')"
                            class="p-3.5 rounded-xl border text-left transition-colors min-h-[44px] cursor-pointer bg-indigo-950/70 border-indigo-500 text-white"
                        >
                            <div class="font-bold text-sm text-indigo-200">Bola de Nieve</div>
                            <div class="text-xs text-indigo-200/80 mt-1">Menor saldo vivo primero (victorias rápidas).</div>
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="switchStrategy('snowball')"
                            class="p-3.5 rounded-xl border text-left transition-colors min-h-[44px] cursor-pointer bg-zinc-950/60 border-zinc-800 text-zinc-300 hover:bg-zinc-800/60 hover:text-white"
                        >
                            <div class="font-bold text-sm text-white">Bola de Nieve</div>
                            <div class="text-xs text-zinc-400 mt-1">Menor saldo vivo primero (victorias rápidas).</div>
                        </button>
                    @endif
                </div>
            </section>

            {{-- Impact Simulator --}}
            <section aria-labelledby="simulator-heading" class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-5 space-y-3">
                <div>
                    <h2 id="simulator-heading" class="text-base font-bold text-white">Simulador de Abonos Extraordinarios</h2>
                    <p class="text-xs text-zinc-400 mt-0.5">
                        Proyecta el impacto real incluyendo intereses mensuales sobre tu deuda foco.
                    </p>
                </div>

                @if ($sortedDebts->isEmpty())
                    <div class="bg-zinc-950/60 border border-zinc-800 rounded-xl p-3.5 text-xs text-zinc-400 leading-relaxed">
                        Registra tu primera deuda con <strong class="text-indigo-300">+ Nuevo Pasivo</strong> para simular cuánto tiempo e interés ahorras con cada abono extra.
                    </div>
                @else
                    @php
                        $simCurrency = $simulationResults['currencyCode'] ?? 'USD';
                        $simExtraVal = max(0.0, is_numeric($simulatorExtra) ? (float) $simulatorExtra : 0.0);
                    @endphp
                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <label for="simulatorExtra" class="text-xs font-semibold text-zinc-300">
                            Abono adicional ({{ $simCurrency }}):
                        </label>
                        <input
                            id="simulatorExtra"
                            type="number"
                            min="0"
                            step="10"
                            wire:model.live.debounce.300ms="simulatorExtra"
                            class="w-36 bg-zinc-950 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm font-bold font-mono tabular-nums outline-none focus:border-indigo-500 min-h-[44px]"
                            placeholder="50.00"
                        />
                    </div>

                    @if (! empty($simulationResults))
                        <div class="bg-zinc-950/60 border border-zinc-800 rounded-xl p-3.5 text-xs space-y-1.5">
                            <div class="text-zinc-300">
                                Objetivo foco: <strong class="text-white">{{ $simulationResults['targetDebtName'] }}</strong>
                                <span class="font-mono tabular-nums text-zinc-400">
                                    (Saldo: {{ DebtManagerView::formatCurrency((float) $simulationResults['balance'], $simCurrency) }})
                                </span>
                            </div>

                            @if ($simulationResults['isImmediatePayoff'])
                                <div class="text-emerald-400 font-semibold pt-1 space-y-0.5 font-mono">
                                    <div>
                                        ¡Con este abono de {{ DebtManagerView::formatCurrency($simExtraVal, $simCurrency) }} liquidas el 100% de esta deuda de inmediato!
                                    </div>
                                    @if ($simulationResults['surplus'] > 0)
                                        <div class="text-xs text-zinc-400 font-sans font-normal">
                                            Te sobran <strong class="text-emerald-300 font-mono tabular-nums">{{ DebtManagerView::formatCurrency((float) $simulationResults['surplus'], $simCurrency) }}</strong> para tu siguiente meta o pasivo.
                                        </div>
                                    @endif
                                </div>
                            @elseif ($simulationResults['acceleratedStalled'])
                                <div class="text-amber-300 font-medium pt-0.5">
                                    El pago total mensual no supera los intereses generados ({{ number_format((float) $simulationResults['annualRate'], 1) }}% anual). Sube el abono para reducir capital.
                                </div>
                            @elseif (($simulationResults['minPay'] ?? 0) > 0 && ! $simulationResults['standardStalled'])
                                <div class="text-zinc-400 font-mono tabular-nums">
                                    Solo cuota mínima: <span class="text-zinc-200">{{ $simulationResults['monthsStandard'] }} {{ $simulationResults['monthsStandard'] === 1 ? 'mes' : 'meses' }}</span> ·
                                    Con abono extra: <strong class="text-emerald-400">{{ $simulationResults['monthsAccelerated'] }} {{ $simulationResults['monthsAccelerated'] === 1 ? 'mes' : 'meses' }}</strong>
                                </div>
                                <div class="text-emerald-400 font-semibold pt-0.5 font-mono tabular-nums">
                                    ¡Ahorras {{ $simulationResults['monthsSaved'] }} {{ $simulationResults['monthsSaved'] === 1 ? 'mes' : 'meses' }} de pagos!
                                </div>
                            @else
                                <div class="text-emerald-400 font-semibold pt-0.5 font-mono tabular-nums">
                                    Abonando {{ DebtManagerView::formatCurrency($simExtraVal, $simCurrency) }}/mes la liquidas en aprox. {{ $simulationResults['monthsAccelerated'] }} {{ $simulationResults['monthsAccelerated'] === 1 ? 'mes' : 'meses' }}.
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            </section>
        </div>

        {{-- Active Debts List --}}
        <section aria-labelledby="debts-list-heading" class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h1 id="debts-list-heading" class="text-lg font-bold text-white">Pasivos Ordenados por Prioridad</h1>
                    <p class="text-xs text-zinc-400">Edita condiciones, amplía un préstamo existente, abona directo o archiva deudas con historial.</p>
                </div>

                @if ($archivedDebts->isNotEmpty() || $showArchived)
                    <button
                        type="button"
                        wire:click="$toggle('showArchived')"
                        class="px-3 py-2 rounded-xl text-xs font-semibold border border-zinc-700 bg-zinc-900 hover:bg-zinc-800 text-zinc-200 min-h-[44px] self-start sm:self-auto cursor-pointer transition-colors"
                    >
                        {{ $showArchived ? 'Ocultar archivadas' : 'Ver archivadas (' . $archivedDebts->count() . ')' }}
                    </button>
                @endif
            </div>

            <div class="space-y-3">
                @forelse ($sortedDebts as $index => $debt)
                    @php
                        $init = (float) $debt->initial_balance;
                        $curr = (float) $debt->current_balance;
                        $debtCurrency = $debt->currency_code ?: 'USD';
                        $amortized = $init > 0 ? min(100, max(0, round(($init - $curr) / $init * 100, 1))) : 0;
                        $isSettled = $curr <= 0.0;
                    @endphp
                    <article wire:key="debt-card-{{ $debt->id }}" class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 sm:p-5 space-y-4">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-6 h-6 rounded-full bg-indigo-600/30 text-indigo-300 font-bold text-xs flex items-center justify-center border border-indigo-500/40 font-mono tabular-nums shrink-0">
                                        #{{ $index + 1 }}
                                    </span>
                                    <h3 class="font-bold text-base text-white truncate">{{ $debt->name }}</h3>
                                    <x-badge variant="neutral" size="xs" class="bg-zinc-800 text-zinc-300">{{ $debtCurrency }}</x-badge>
                                    @if ($index === 0 && ! $isSettled)
                                        <x-badge variant="warning" size="xs">Foco Principal</x-badge>
                                    @endif
                                    @if ($isSettled)
                                        <x-badge variant="success" size="xs">Liquidada</x-badge>
                                    @endif
                                </div>

                                <div class="text-xs text-zinc-400 font-mono tabular-nums flex flex-wrap items-center gap-x-2 gap-y-1">
                                    @if ($debt->creditor)
                                        <span class="font-sans">Acreedor: <strong class="text-zinc-200">{{ $debt->creditor }}</strong></span>
                                        <span class="text-zinc-600">·</span>
                                    @endif
                                    @if ((float) $debt->annual_interest_rate > 0 || (float) $debt->minimum_payment > 0)
                                        <span>Tasa: <strong class="text-zinc-200">{{ number_format((float) $debt->annual_interest_rate, 2) }}% anual</strong></span>
                                        <span class="text-zinc-600">·</span>
                                        <span>Cuota mín: <strong class="text-zinc-200">{{ DebtManagerView::formatCurrency((float) $debt->minimum_payment, $debtCurrency) }}</strong></span>
                                    @else
                                        <span class="font-sans text-zinc-400">Préstamo directo (0% interés)</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between lg:justify-end gap-4">
                                <div class="text-left sm:text-right">
                                    <div class="text-xs text-zinc-400">Saldo actual vivo</div>
                                    <div class="text-2xl font-extrabold font-mono tabular-nums {{ $isSettled ? 'text-emerald-400' : 'text-white' }}">
                                        {{ DebtManagerView::formatCurrency($curr, $debtCurrency) }}
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if (! $isSettled)
                                        <button
                                            type="button"
                                            wire:click="openPayDebtModal({{ $debt->id }})"
                                            class="px-3 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white min-h-[44px] transition-colors cursor-pointer"
                                        >
                                            Abonar
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="openAddPrincipalModal({{ $debt->id }})"
                                        class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-indigo-600 text-zinc-200 hover:text-white border border-zinc-700 min-h-[44px] transition-colors cursor-pointer"
                                    >
                                        + Capital
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="openEditDebtModal({{ $debt->id }})"
                                        class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 min-h-[44px] transition-colors cursor-pointer"
                                    >
                                        Editar
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="deleteDebt({{ $debt->id }})"
                                        wire:confirm="Si este pasivo tiene pagos o partidas históricas se archivará para conservar tu historial; si no tiene registros se eliminará. ¿Continuar?"
                                        class="p-2.5 text-zinc-400 hover:text-amber-300 hover:bg-amber-500/10 border border-zinc-800 rounded-xl transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
                                        title="Archivar o eliminar pasivo"
                                        aria-label="Archivar o eliminar pasivo {{ $debt->name }}"
                                    >
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Amortization Progress Bar --}}
                        <div class="space-y-1">
                            <div class="flex justify-between text-xs text-zinc-400 font-mono tabular-nums">
                                <span>Amortizado: {{ $amortized }}%</span>
                                <span>Monto inicial acumulado: {{ DebtManagerView::formatCurrency($init, $debtCurrency) }}</span>
                            </div>
                            <div class="w-full bg-zinc-800 rounded-full h-2 overflow-hidden">
                                <div class="bg-indigo-500 h-2 rounded-full transition-all duration-300" style="width: {{ $amortized }}%"></div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="text-center py-10 px-4 text-zinc-400 text-sm bg-zinc-900/50 rounded-2xl border border-zinc-800 space-y-3">
                        <p>No hay pasivos activos registrados en este workspace.</p>
                        <x-button wire:click="openDebtModal" variant="primary" size="sm" class="min-h-[44px]">
                            + Nuevo Pasivo
                        </x-button>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Archived Debts Drawer/Section --}}
        @if ($showArchived && $archivedDebts->isNotEmpty())
            <section aria-labelledby="archived-debts-heading" class="space-y-3">
                <div>
                    <h2 id="archived-debts-heading" class="text-base font-bold text-zinc-200">Pasivos Archivados</h2>
                    <p class="text-xs text-zinc-400">Deudas cerradas cuyo historial contable y pagos se conservan intactos.</p>
                </div>

                <div class="rounded-2xl bg-zinc-900/50 border border-zinc-800 divide-y divide-zinc-800/80">
                    @foreach ($archivedDebts as $arch)
                        @php $archCurrency = $arch->currency_code ?: 'USD'; @endphp
                        <div wire:key="archived-debt-{{ $arch->id }}" class="px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-sm text-zinc-200 truncate">{{ $arch->name }}</span>
                                    <x-badge variant="neutral" size="xs">{{ $archCurrency }}</x-badge>
                                </div>
                                <div class="text-xs text-zinc-400 font-mono tabular-nums mt-0.5">
                                    Saldo al archivar: {{ DebtManagerView::formatCurrency((float) $arch->current_balance, $archCurrency) }}
                                    · Inicial: {{ DebtManagerView::formatCurrency((float) $arch->initial_balance, $archCurrency) }}
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    wire:click="restoreDebt({{ $arch->id }})"
                                    class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-indigo-600 text-zinc-200 hover:text-white border border-zinc-700 min-h-[44px] transition-colors cursor-pointer"
                                >
                                    Reactivar
                                </button>
                                <button
                                    type="button"
                                    wire:click="openAddPrincipalModal({{ $arch->id }})"
                                    class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 min-h-[44px] transition-colors cursor-pointer"
                                >
                                    + Nuevo préstamo
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Payment History --}}
        <section aria-labelledby="payments-history-heading" class="space-y-3">
            <div>
                <h2 id="payments-history-heading" class="text-lg font-bold text-white">Historial Reciente de Amortizaciones</h2>
                <p class="text-xs text-zinc-400">Registro auditable de pagos de capital efectuados a pasivos.</p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-zinc-800 bg-zinc-900/50">
                <table class="w-full text-left text-sm text-zinc-300">
                    <thead class="bg-zinc-900/90 text-xs text-zinc-400 border-b border-zinc-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Fecha</th>
                            <th class="px-4 py-3 font-semibold">Deuda</th>
                            <th class="px-4 py-3 text-right font-semibold">Principal</th>
                            <th class="px-4 py-3 text-right font-semibold">Moneda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800/60 font-mono text-xs">
                        @forelse ($recentPayments as $payment)
                            @php $payCurr = $payment->currency_code ?: 'USD'; @endphp
                            <tr class="hover:bg-zinc-800/30">
                                <td class="px-4 py-3 font-sans text-zinc-400 whitespace-nowrap">{{ $payment->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-sans font-semibold text-white">{{ $payment->debt?->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-right font-bold text-emerald-400 tabular-nums whitespace-nowrap">
                                    {{ DebtManagerView::formatCurrency((float) $payment->principal_amount, $payCurr) }}
                                </td>
                                <td class="px-4 py-3 text-right font-sans text-zinc-400">{{ $payCurr }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-8 text-zinc-400 font-sans">
                                    Aún no hay registros de amortización realizados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Create / Edit Debt Modal --}}
    @if ($showDebtModal)
        <div
            wire:keydown.escape="$set('showDebtModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">
                        {{ $editingDebtId ? 'Editar Pasivo o Deuda' : 'Registrar Nuevo Pasivo' }}
                    </h3>
                    <button
                        type="button"
                        wire:click="$set('showDebtModal', false)"
                        class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Cerrar modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveDebt" class="space-y-4">
                    <div>
                        <label for="debtName" class="block text-xs font-semibold text-zinc-300 mb-1">Nombre de la Deuda</label>
                        <x-input id="debtName" name="debtName" wire:model="debtName" placeholder="Ej: Deuda Leonel o Tarjeta Visa" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="currencyCode" class="block text-xs font-semibold text-zinc-300 mb-1">Moneda</label>
                            <select
                                id="currencyCode"
                                wire:model="currencyCode"
                                @if ($editingDebtHasHistory) disabled @endif
                                class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 min-h-[44px] disabled:opacity-60"
                            >
                                <option value="USD">USD ($)</option>
                                <option value="VES">VES (Bs)</option>
                                <option value="COP">COP ($)</option>
                            </select>
                            @if ($editingDebtHasHistory)
                                <span class="text-[11px] text-zinc-400 mt-1 block">Bloqueada por historial de pagos.</span>
                            @endif
                        </div>

                        <div>
                            <label for="creditor" class="block text-xs font-semibold text-zinc-300 mb-1">Acreedor (Opcional)</label>
                            <x-input id="creditor" name="creditor" wire:model="creditor" placeholder="Ej: Leonel o Banco" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 {{ $editingDebtId ? 'sm:grid-cols-2' : '' }} gap-3">
                        <div>
                            <label for="totalAmount" class="block text-xs font-semibold text-zinc-300 mb-1">
                                {{ $editingDebtId ? 'Monto Inicial (' . $currencyCode . ')' : 'Monto Total (' . $currencyCode . ')' }}
                            </label>
                            <x-input id="totalAmount" name="totalAmount" wire:model="totalAmount" type="number" step="0.01" placeholder="500.00" class="font-mono tabular-nums" />
                        </div>

                        @if ($editingDebtId)
                            <div>
                                <label for="currentBalance" class="block text-xs font-semibold text-zinc-300 mb-1">
                                    Saldo Actual ({{ $currencyCode }})
                                </label>
                                <x-input id="currentBalance" name="currentBalance" wire:model="currentBalance" type="number" step="0.01" placeholder="350.00" class="font-mono tabular-nums" />
                            </div>
                        @endif
                    </div>

                    {{-- Advanced Options Toggle --}}
                    <div class="pt-1">
                        <button
                            type="button"
                            wire:click="$toggle('showAdvancedOptions')"
                            class="text-xs text-indigo-400 hover:text-indigo-300 transition-colors flex items-center gap-1.5 font-medium py-2 min-h-[44px] cursor-pointer"
                        >
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 {{ $showAdvancedOptions ? 'rotate-90' : '' }}" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                            </svg>
                            <span>{{ $showAdvancedOptions ? 'Ocultar tasa y cuota' : '+ Tasa de interés y cuota mínima (opcional)' }}</span>
                        </button>

                        @if ($showAdvancedOptions)
                            <div class="grid grid-cols-2 gap-3 mt-1 p-3.5 bg-zinc-950/60 border border-zinc-800 rounded-xl">
                                <div>
                                    <label for="interestRate" class="block text-xs font-semibold text-zinc-300 mb-1">Tasa Anual (%)</label>
                                    <x-input id="interestRate" name="interestRate" wire:model="interestRate" type="number" step="0.01" placeholder="0.00" class="font-mono tabular-nums" />
                                </div>

                                <div>
                                    <label for="minimumPayment" class="block text-xs font-semibold text-zinc-300 mb-1">Cuota Mínima</label>
                                    <x-input id="minimumPayment" name="minimumPayment" wire:model="minimumPayment" type="number" step="0.01" placeholder="0.00" class="font-mono tabular-nums" />
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showDebtModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            {{ $editingDebtId ? 'Guardar Cambios' : 'Guardar Pasivo' }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Expand Principal / New Loan Modal --}}
    @if ($showAddPrincipalModal)
        <div
            wire:keydown.escape="$set('showAddPrincipalModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <div>
                        <h3 class="text-lg font-bold text-white">Ampliar Préstamo / Sumar Capital</h3>
                        @if ($principalDebt)
                            <p class="text-xs text-zinc-400">{{ $principalDebt->name }} ({{ $principalDebt->currency_code }})</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showAddPrincipalModal', false)"
                        class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Cerrar modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="addPrincipal" class="space-y-4">
                    <div>
                        <label for="additionalPrincipal" class="block text-xs font-semibold text-zinc-300 mb-1">
                            Monto nuevo prestado ({{ $principalDebt?->currency_code ?? 'USD' }})
                        </label>
                        <x-input id="additionalPrincipal" name="additionalPrincipal" wire:model="additionalPrincipal" type="number" step="0.01" placeholder="100.00" class="font-mono tabular-nums" />
                        <p class="text-[11px] text-zinc-400 mt-1">Se sumará tanto al saldo vivo como al monto inicial acumulado sin crear una deuda duplicada.</p>
                    </div>

                    <div>
                        <label for="principalAccountId" class="block text-xs font-semibold text-zinc-300 mb-1">¿Ingresó a alguna cuenta? (Opcional)</label>
                        <select id="principalAccountId" wire:model="principalAccountId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 min-h-[44px] cursor-pointer">
                            <option value="">No modificar saldo de cuentas</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->currency_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="principalNote" class="block text-xs font-semibold text-zinc-300 mb-1">Nota (Opcional)</label>
                        <x-input id="principalNote" name="principalNote" wire:model="principalNote" placeholder="Ej: Segundo préstamo para vehículo" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showAddPrincipalModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Sumar a la Deuda
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Direct Payment Modal --}}
    @if ($showPayDebtModal)
        <div
            wire:keydown.escape="$set('showPayDebtModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <div>
                        <h3 class="text-lg font-bold text-white">Registrar Abono Directo</h3>
                        @if ($payDebt)
                            <p class="text-xs text-zinc-400">
                                {{ $payDebt->name }} · Saldo vivo: {{ DebtManagerView::formatCurrency((float) $payDebt->current_balance, $payDebt->currency_code ?: 'USD') }}
                            </p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showPayDebtModal', false)"
                        class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center transition-colors cursor-pointer"
                        aria-label="Cerrar modal"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="recordDirectPayment" class="space-y-4">
                    <div>
                        <label for="payAmount" class="block text-xs font-semibold text-zinc-300 mb-1">
                            Monto a abonar ({{ $payDebt?->currency_code ?? 'USD' }})
                        </label>
                        <x-input id="payAmount" name="payAmount" wire:model="payAmount" type="number" step="0.01" placeholder="50.00" class="font-mono tabular-nums" />
                    </div>

                    <div>
                        <label for="payAccountId" class="block text-xs font-semibold text-zinc-300 mb-1">Cuenta de origen</label>
                        <select id="payAccountId" wire:model="payAccountId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm outline-none focus:border-indigo-500 min-h-[44px] cursor-pointer">
                            <option value="">Cuenta automática por moneda</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }} ({{ $account->currency_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="payNote" class="block text-xs font-semibold text-zinc-300 mb-1">Nota (Opcional)</label>
                        <x-input id="payNote" name="payNote" wire:model="payNote" placeholder="Ej: Abono quincenal anticipado" />
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showPayDebtModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="success" class="min-h-[44px]">
                            Confirmar Abono
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Bottom Navigation --}}
    <x-app-bottom-nav />
</div>
