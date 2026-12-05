<div class="min-h-screen-safe flex flex-col w-full max-w-full">
    <x-app-header title="Cuentas y Tasas" active="accounts">
        <x-slot:actions>
            <x-button wire:click="openTransferModal" variant="neutral" size="sm" class="bg-zinc-800 hover:bg-zinc-700 text-white border border-zinc-700 min-h-[44px] px-3">
                <span>Transferir</span>
            </x-button>

            <x-button wire:click="openCreateAccountModal" variant="primary" size="sm" class="min-h-[44px] px-3 sm:px-4">
                <span>+ Nueva Cuenta</span>
            </x-button>
        </x-slot:actions>
    </x-app-header>

    {{-- Main Container --}}
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 space-y-6">
        @if ($feedbackMessage)
            <div wire:key="accounts-feedback-{{ md5($feedbackMessage) }}">
                <x-alert variant="success" dismissible>
                    <span>{{ $feedbackMessage }}</span>
                </x-alert>
            </div>
        @endif

        {{-- Global Liquidity & Capital Banner --}}
        <livewire:budget.global-liquidity-banner :workspace-id="$selectedWorkspaceId" wire:key="accounts-global-liquidity-banner" />

        {{-- Exchange Rates Panel (Exposed & Actionable) --}}
        <section aria-labelledby="rates-heading" class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-4 sm:p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 id="rates-heading" class="text-lg font-bold text-white">Tasas de Cambio Vigentes</h1>
                    <p class="text-xs text-zinc-400">Cotizaciones usadas para convertir tus cuentas VES y COP a USD (1 USD = X).</p>
                </div>

                <x-button wire:click="syncLiveRates" wire:loading.attr="disabled" variant="neutral" size="sm" class="bg-zinc-800 hover:bg-zinc-700 text-white border border-zinc-700 min-h-[44px] self-start sm:self-auto">
                    <span>Sincronizar Tasas</span>
                </x-button>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-zinc-800/90 rounded-xl overflow-hidden border border-zinc-800">
                <div class="bg-zinc-950/80 p-3.5 space-y-1">
                    <div class="text-xs text-zinc-400">BCV Oficial (VES)</div>
                    <div class="text-lg font-bold font-mono tabular-nums text-white">
                        {{ $latestBcv ? number_format((float) $latestBcv, 2) . ' Bs' : 'N/D' }}
                    </div>
                </div>
                <div class="bg-zinc-950/80 p-3.5 space-y-1">
                    <div class="text-xs text-zinc-400">Paralelo (VES)</div>
                    <div class="text-lg font-bold font-mono tabular-nums text-amber-300">
                        {{ $latestParalelo ? number_format((float) $latestParalelo, 2) . ' Bs' : 'N/D' }}
                    </div>
                </div>
                <div class="bg-zinc-950/80 p-3.5 space-y-1">
                    <div class="text-xs text-zinc-400">Binance P2P (VES)</div>
                    <div class="text-lg font-bold font-mono tabular-nums text-yellow-300">
                        {{ $latestBinanceVes ? number_format((float) $latestBinanceVes, 2) . ' Bs' : 'N/D' }}
                    </div>
                </div>
                <div class="bg-zinc-950/80 p-3.5 space-y-1">
                    <div class="text-xs text-zinc-400">TRM / P2P (COP)</div>
                    <div class="text-lg font-bold font-mono tabular-nums text-emerald-400">
                        {{ $latestCop ? number_format((float) $latestCop, 0) . ' COP' : 'N/D' }}
                    </div>
                </div>
            </div>

            {{-- Manual Rate Quick Override --}}
            <form wire:submit="saveManualRate" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 pt-1 items-end">
                <div>
                    <label for="manualRateCurrency" class="block text-xs font-medium text-zinc-400 mb-1">Moneda</label>
                    <select id="manualRateCurrency" wire:model.live="manualRateCurrency" class="w-full bg-zinc-950 border border-zinc-800 text-white rounded-xl px-3 py-2 text-xs min-h-[44px] outline-none focus:border-indigo-500">
                        <option value="VES">VES (Bolívares)</option>
                        <option value="COP">COP (Pesos)</option>
                    </select>
                </div>

                <div>
                    <label for="manualRateSource" class="block text-xs font-medium text-zinc-400 mb-1">Fuente</label>
                    <select id="manualRateSource" wire:model="manualRateSource" class="w-full bg-zinc-950 border border-zinc-800 text-white rounded-xl px-3 py-2 text-xs min-h-[44px] outline-none focus:border-indigo-500">
                        @if ($manualRateCurrency === 'VES')
                            <option value="bcv">BCV Oficial</option>
                            <option value="paralelo">Paralelo</option>
                            <option value="binance">Binance P2P</option>
                        @else
                            <option value="official">TRM Oficial</option>
                            <option value="binance">Binance P2P</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label for="manualRateQuote" class="block text-xs font-medium text-zinc-400 mb-1">Cotización (1 USD = ?)</label>
                    <x-input id="manualRateQuote" name="manualRateQuote" wire:model="manualRateQuote" type="number" step="0.01" placeholder="Ej: 110.00" class="font-mono tabular-nums text-sm" />
                </div>

                <x-button type="submit" variant="primary" size="sm" class="min-h-[44px] w-full">
                    Fijar tasa manual
                </x-button>
            </form>
        </section>

        {{-- Accounts Section --}}
        <section aria-labelledby="accounts-list-heading" class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 id="accounts-list-heading" class="text-lg font-bold text-white">Cuentas y Billeteras</h2>
                    <p class="text-xs text-zinc-400">Edita saldos o archiva cuentas con historial sin perder auditoría.</p>
                </div>

                @if ($archivedAccounts->isNotEmpty() || $showArchived)
                    <button
                        type="button"
                        wire:click="$toggle('showArchived')"
                        class="px-3 py-2 rounded-xl text-xs font-semibold border border-zinc-700 bg-zinc-900 hover:bg-zinc-800 text-zinc-200 min-h-[44px] self-start sm:self-auto cursor-pointer transition-colors"
                    >
                        {{ $showArchived ? 'Ocultar archivadas' : 'Ver archivadas (' . $archivedAccounts->count() . ')' }}
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($accounts as $account)
                    @php
                        $approxUsd = $account->currency_code !== 'USD' ? (float) $account->getBalanceInUsd() : null;
                        $balFloat = (float) $account->opening_balance;
                    @endphp
                    <article wire:key="account-card-{{ $account->id }}" class="rounded-2xl bg-zinc-900/75 border border-zinc-800 p-5 flex flex-col justify-between gap-4">
                        <div class="flex justify-between items-start gap-3">
                            <div class="min-w-0">
                                <h3 class="font-bold text-white text-base truncate">{{ $account->name }}</h3>
                                <div class="mt-1">
                                    <x-badge variant="neutral" size="xs" class="bg-zinc-800 text-zinc-300">{{ $account->currency_code }}</x-badge>
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button
                                    type="button"
                                    wire:click="openEditAccountModal({{ $account->id }})"
                                    class="p-2 text-zinc-400 hover:text-white hover:bg-zinc-800 rounded-xl transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
                                    title="Editar Cuenta"
                                    aria-label="Editar {{ $account->name }}"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    wire:click="deleteAccount({{ $account->id }})"
                                    wire:confirm="Si esta cuenta tiene movimientos históricos se archivará para conservar tu auditoría; si está vacía se eliminará. ¿Continuar?"
                                    class="p-2 text-zinc-400 hover:text-amber-300 hover:bg-amber-500/10 rounded-xl transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer"
                                    title="Archivar o eliminar cuenta"
                                    aria-label="Archivar o eliminar {{ $account->name }}"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-between items-baseline pt-2 border-t border-zinc-800/80">
                            <span class="text-xs text-zinc-400">Saldo vivo</span>
                            <div class="text-right">
                                <div class="text-xl font-extrabold font-mono tabular-nums {{ $balFloat < 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                                    @if ($account->currency_code === 'USD')
                                        ${{ number_format($balFloat, 2) }}
                                    @else
                                        {{ number_format($balFloat, 2) }} <span class="text-xs font-semibold text-zinc-400 font-sans">{{ $account->currency_code }}</span>
                                    @endif
                                </div>
                                @if ($approxUsd !== null)
                                    <div class="text-[11px] text-zinc-400 font-mono tabular-nums">
                                        ≈ ${{ number_format($approxUsd, 2) }} USD
                                    </div>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full text-center py-10 text-zinc-400 text-sm bg-zinc-900/50 rounded-2xl border border-zinc-800 space-y-3">
                        <p>No hay cuentas activas registradas en este momento.</p>
                        <x-button wire:click="openCreateAccountModal" variant="primary" size="sm" class="min-h-[44px]">
                            + Crear tu primera cuenta
                        </x-button>
                    </div>
                @endforelse
            </div>

            @if ($showArchived && $archivedAccounts->isNotEmpty())
                <div class="rounded-2xl bg-zinc-900/50 border border-zinc-800 divide-y divide-zinc-800/80">
                    @foreach ($archivedAccounts as $archAcc)
                        <div wire:key="archived-account-{{ $archAcc->id }}" class="px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-semibold text-sm text-zinc-200">{{ $archAcc->name }} ({{ $archAcc->currency_code }})</div>
                                <div class="text-xs text-zinc-400 font-mono tabular-nums">
                                    Saldo archivado: {{ number_format((float) $archAcc->opening_balance, 2) }} {{ $archAcc->currency_code }}
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="restoreAccount({{ $archAcc->id }})"
                                class="px-3 py-2 rounded-xl text-xs font-semibold bg-zinc-800 hover:bg-indigo-600 text-zinc-200 hover:text-white border border-zinc-700 min-h-[44px] cursor-pointer transition-colors"
                            >
                                Reactivar
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Recent Transfers & Transactions Ledger --}}
        <section aria-labelledby="ledger-heading" class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 id="ledger-heading" class="text-lg font-bold text-white">Movimientos y Transferencias</h2>
                    <p class="text-xs text-zinc-400">Historial auditable de egresos, ingresos y transferencias por cuenta.</p>
                </div>

                <div class="flex items-center gap-2">
                    <label for="filterAccountId" class="text-xs text-zinc-400 whitespace-nowrap">Cuenta:</label>
                    <select id="filterAccountId" wire:model.live="filterAccountId" class="bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-xs outline-none focus:border-indigo-500 cursor-pointer min-h-[44px]">
                        <option value="">Todas las cuentas</option>
                        @foreach ($allWorkspaceAccounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency_code }}){{ $acc->is_active ? '' : ' · Archivada' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Mobile Cards (md:hidden) --}}
            <div class="md:hidden space-y-2.5">
                @forelse ($recentTransactions as $tx)
                    @php
                        $curr = $tx->currency_code ?: 'USD';
                        $formattedAmount = number_format((float) $tx->amount_original, 2);
                    @endphp
                    <div wire:key="tx-card-{{ $tx->id }}" class="rounded-2xl bg-zinc-900/70 border border-zinc-800 p-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-white truncate">{{ $tx->budgetItem?->title ?? $tx->notes ?? 'Movimiento' }}</div>
                            <div class="text-xs text-zinc-400">
                                {{ $tx->account?->name ?? 'N/A' }}
                                @if ($tx->counterAccount)
                                    → {{ $tx->counterAccount->name }}
                                @endif
                                · {{ $tx->occurred_at?->format('d/m H:i') }}
                            </div>
                        </div>
                        <div class="text-right shrink-0 font-mono text-sm font-bold tabular-nums {{ $tx->transaction_type === 'income' ? 'text-emerald-400' : ($tx->transaction_type === 'transfer' ? 'text-indigo-300' : 'text-white') }}">
                            {{ $tx->transaction_type === 'income' ? '+' : ($tx->transaction_type === 'transfer' ? '' : '-') }}{{ $curr === 'USD' ? '$' . $formattedAmount : $formattedAmount . ' ' . $curr }}
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-zinc-400 text-xs bg-zinc-900/50 rounded-2xl border border-zinc-800">
                        No hay movimientos registrados para este criterio.
                    </div>
                @endforelse
            </div>

            {{-- Desktop Table (hidden md:block) --}}
            <div class="hidden md:block overflow-x-auto rounded-2xl border border-zinc-800 bg-zinc-900/60">
                <table class="w-full text-left text-sm text-zinc-300">
                    <thead class="bg-zinc-900/90 text-xs text-zinc-400 border-b border-zinc-800">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Fecha</th>
                            <th class="px-4 py-3 font-semibold">Tipo</th>
                            <th class="px-4 py-3 font-semibold">Cuenta</th>
                            <th class="px-4 py-3 font-semibold">Concepto / Partida</th>
                            <th class="px-4 py-3 text-right font-semibold">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800/60 font-mono text-xs">
                        @forelse ($recentTransactions as $tx)
                            <tr wire:key="tx-row-{{ $tx->id }}" class="hover:bg-zinc-800/35">
                                <td class="px-4 py-3 font-sans text-zinc-400 whitespace-nowrap">{{ $tx->occurred_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 font-sans font-semibold">
                                    @if ($tx->transaction_type === 'income')
                                        <span class="text-emerald-400">Ingreso</span>
                                    @elseif ($tx->transaction_type === 'transfer')
                                        <span class="text-indigo-300">Transferencia</span>
                                    @elseif ($tx->transaction_type === 'debt_payment')
                                        <span class="text-amber-300">Abono Deuda</span>
                                    @else
                                        <span class="text-zinc-200">Gasto</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-sans text-zinc-300">
                                    {{ $tx->account?->name ?? 'N/A' }}
                                    @if ($tx->counterAccount)
                                        <span class="text-zinc-500">→</span> {{ $tx->counterAccount->name }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-sans text-zinc-300">
                                    {{ $tx->budgetItem?->title ?? $tx->notes ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums whitespace-nowrap">
                                    @php
                                        $curr = $tx->currency_code ?: 'USD';
                                        $formattedAmount = number_format((float) $tx->amount_original, 2);
                                    @endphp
                                    @if ($tx->transaction_type === 'income')
                                        <span class="text-emerald-400">+{{ $curr === 'USD' ? '$' . $formattedAmount : $formattedAmount . ' ' . $curr }}</span>
                                    @elseif ($tx->transaction_type === 'transfer')
                                        <span class="text-indigo-300">{{ $curr === 'USD' ? '$' . $formattedAmount : $formattedAmount . ' ' . $curr }}</span>
                                    @else
                                        <span class="text-white">-{{ $curr === 'USD' ? '$' . $formattedAmount : $formattedAmount . ' ' . $curr }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-zinc-400 font-sans">
                                    No hay transferencias o transacciones registradas para este criterio.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Create Account Modal --}}
    @if ($showCreateAccountModal)
        <div
            wire:keydown.escape="$set('showCreateAccountModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">Agregar Nueva Cuenta</h3>
                    <button type="button" wire:click="$set('showCreateAccountModal', false)" class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer" aria-label="Cerrar modal">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="createAccount" class="space-y-3">
                    <div>
                        <label for="newAccountName" class="block text-xs font-semibold text-zinc-300 mb-1">Nombre de la Cuenta</label>
                        <x-input id="newAccountName" name="newAccountName" wire:model="newAccountName" placeholder="Ej: Banesco USD o Billetera Digital" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="newAccountCurrency" class="block text-xs font-semibold text-zinc-300 mb-1">Moneda</label>
                            <select id="newAccountCurrency" wire:model.live="newAccountCurrency" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-500 min-h-[44px]">
                                <option value="USD">USD — Dólar ($)</option>
                                <option value="VES">VES — Bolívar (Bs)</option>
                                <option value="COP">COP — Peso ($)</option>
                            </select>
                        </div>

                        <div>
                            <label for="newAccountBalance" class="block text-xs font-semibold text-zinc-300 mb-1">
                                Saldo Inicial ({{ strtoupper($newAccountCurrency ?: 'USD') }})
                            </label>
                            <x-input id="newAccountBalance" name="newAccountBalance" wire:model="newAccountBalance" type="number" step="0.01" class="font-mono tabular-nums" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showCreateAccountModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Crear Cuenta
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Transfer Modal --}}
    @if ($showTransferModal)
        <div
            wire:keydown.escape="$set('showTransferModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">Transferencia entre Cuentas</h3>
                    <button type="button" wire:click="$set('showTransferModal', false)" class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer" aria-label="Cerrar modal">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="executeTransfer" class="space-y-3.5">
                    <div>
                        <label for="fromAccountId" class="block text-xs font-semibold text-zinc-300 mb-1">Cuenta de Origen</label>
                        <select id="fromAccountId" wire:model.live="fromAccountId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-500 min-h-[44px]">
                            <option value="">Seleccione cuenta de origen...</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency_code === 'USD' ? '$' . number_format((float) $acc->opening_balance, 2) : number_format((float) $acc->opening_balance, 2) . ' ' . $acc->currency_code }})</option>
                            @endforeach
                        </select>
                        @error('fromAccountId') <span class="text-rose-400 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="toAccountId" class="block text-xs font-semibold text-zinc-300 mb-1">Cuenta de Destino</label>
                        <select id="toAccountId" wire:model.live="toAccountId" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-500 min-h-[44px]">
                            <option value="">Seleccione cuenta de destino...</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency_code === 'USD' ? '$' . number_format((float) $acc->opening_balance, 2) : number_format((float) $acc->opening_balance, 2) . ' ' . $acc->currency_code }})</option>
                            @endforeach
                        </select>
                        @error('toAccountId') <span class="text-rose-400 text-xs">{{ $message }}</span> @enderror
                    </div>

                    @php
                        $conversion = $this->getTransferConversionDetails();
                        $fromAcc = $fromAccountId ? $accounts->firstWhere('id', $fromAccountId) : null;
                        $toAcc = $toAccountId ? $accounts->firstWhere('id', $toAccountId) : null;
                    @endphp

                    <div>
                        <label for="transferAmount" class="block text-xs font-semibold text-zinc-300 mb-1">
                            Monto a Transferir {{ $fromAcc ? "({$fromAcc->currency_code})" : '' }}
                        </label>
                        <x-input id="transferAmount" name="transferAmount" wire:model.live="transferAmount" type="number" step="0.01" placeholder="0.00" class="font-mono tabular-nums" />
                    </div>

                    @if ($conversion['isCrossCurrency'] && $fromAcc && $toAcc)
                        <div class="space-y-2.5 p-3 bg-zinc-950/70 border border-zinc-800 rounded-xl">
                            <div>
                                <label for="transferRateSource" class="block text-xs font-semibold text-zinc-300 mb-1">Tasa de Cambio</label>
                                <select id="transferRateSource" wire:model.live="transferRateSource" class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-indigo-500 min-h-[44px]">
                                    @if (in_array($conversion['fromCurrency'], ['USD', 'VES'], true) && in_array($conversion['toCurrency'], ['USD', 'VES'], true))
                                        <option value="bcv">BCV Oficial — {{ $latestBcv ? number_format((float) $latestBcv, 2) . ' Bs/$' : 'N/D' }}</option>
                                        <option value="paralelo">Paralelo — {{ $latestParalelo ? number_format((float) $latestParalelo, 2) . ' Bs/$' : 'N/D' }}</option>
                                        <option value="binance">Binance P2P — {{ $latestBinanceVes ? number_format((float) $latestBinanceVes, 2) . ' Bs/$' : 'N/D' }}</option>
                                        <option value="custom">Tasa Personalizada (Manual)</option>
                                    @elseif (in_array($conversion['fromCurrency'], ['USD', 'COP'], true) && in_array($conversion['toCurrency'], ['USD', 'COP'], true))
                                        <option value="official">TRM Oficial — {{ $latestCop ? number_format((float) $latestCop, 2) . ' COP/$' : 'N/D' }}</option>
                                        <option value="binance">Binance P2P — {{ $latestCopBinance ? number_format((float) $latestCopBinance, 2) . ' COP/$' : 'N/D' }}</option>
                                        <option value="custom">Tasa Personalizada (Manual)</option>
                                    @else
                                        <option value="auto">Tasa Cruzada Automática</option>
                                        <option value="custom">Tasa Personalizada (Manual)</option>
                                    @endif
                                </select>
                            </div>

                            @if ($transferRateSource === 'custom')
                                <div>
                                    <label for="customExchangeRate" class="block text-xs font-semibold text-zinc-300 mb-1">
                                        @if (in_array($conversion['fromCurrency'], ['USD', 'VES'], true) && in_array($conversion['toCurrency'], ['USD', 'VES'], true))
                                            Tasa Manual (Bs por 1 USD)
                                        @elseif (in_array($conversion['fromCurrency'], ['USD', 'COP'], true) && in_array($conversion['toCurrency'], ['USD', 'COP'], true))
                                            Tasa Manual (COP por 1 USD)
                                        @else
                                            Tasa Manual (1 {{ $conversion['fromCurrency'] }} = ? {{ $conversion['toCurrency'] }})
                                        @endif
                                    </label>
                                    <x-input id="customExchangeRate" name="customExchangeRate" wire:model.live="customExchangeRate" type="number" step="0.01" placeholder="Ej: 1045.50" />
                                </div>
                            @endif

                            @if ((float) $transferAmount > 0)
                                <div class="border-t border-zinc-800/80 pt-2 space-y-1 text-xs font-mono tabular-nums">
                                    <div class="flex justify-between text-zinc-400">
                                        <span>Debita de {{ $fromAcc->name }}:</span>
                                        <span class="font-bold text-white">{{ number_format((float) $transferAmount, 2) }} {{ $fromAcc->currency_code }}</span>
                                    </div>
                                    <div class="flex justify-between text-indigo-300 text-[11px]">
                                        <span>Tasa:</span>
                                        <span class="truncate ml-2 text-right">{{ $conversion['rateLabel'] }}</span>
                                    </div>
                                    <div class="flex justify-between text-emerald-400 font-bold border-t border-zinc-800/60 pt-1">
                                        <span>Acredita en {{ $toAcc->name }}:</span>
                                        <span>+{{ number_format((float) $conversion['destinationAmount'], 2) }} {{ $toAcc->currency_code }}</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div>
                        <label for="transferNotes" class="block text-xs font-semibold text-zinc-300 mb-1">Notas (Opcional)</label>
                        <x-input id="transferNotes" name="transferNotes" wire:model="transferNotes" placeholder="Ej: Retiro de ganancias" />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showTransferModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Ejecutar Transferencia
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Edit Account Modal --}}
    @if ($showEditAccountModal)
        <div
            wire:keydown.escape="$set('showEditAccountModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm overflow-y-auto"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between pb-2 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white">Editar Cuenta / Método de Pago</h3>
                    <button type="button" wire:click="$set('showEditAccountModal', false)" class="text-zinc-400 hover:text-white p-1.5 rounded-lg min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer" aria-label="Cerrar modal">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="updateAccount" class="space-y-3">
                    <div>
                        <label for="editAccountName" class="block text-xs font-semibold text-zinc-300 mb-1">Nombre de la Cuenta</label>
                        <x-input id="editAccountName" name="editAccountName" wire:model="editAccountName" placeholder="Ej: Binance o Banesco USD" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="editAccountCurrency" class="block text-xs font-semibold text-zinc-300 mb-1">Moneda</label>
                            <select
                                id="editAccountCurrency"
                                wire:model.live="editAccountCurrency"
                                @if ($editingAccountHasHistory) disabled @endif
                                class="w-full bg-zinc-800 border border-zinc-700 text-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-indigo-500 min-h-[44px] disabled:opacity-60"
                            >
                                <option value="USD">USD — Dólar ($)</option>
                                <option value="VES">VES — Bolívar (Bs)</option>
                                <option value="COP">COP — Peso ($)</option>
                            </select>
                            @if ($editingAccountHasHistory)
                                <span class="text-[11px] text-zinc-400 mt-1 block">Bloqueada por historial.</span>
                            @endif
                        </div>

                        <div>
                            <label for="editAccountBalance" class="block text-xs font-semibold text-zinc-300 mb-1">
                                Saldo Vivo ({{ strtoupper($editAccountCurrency ?: 'USD') }})
                            </label>
                            <x-input id="editAccountBalance" name="editAccountBalance" wire:model="editAccountBalance" type="number" step="0.01" class="font-mono tabular-nums" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-zinc-800/80">
                        <x-button wire:click="$set('showEditAccountModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Actualizar Cuenta
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Bottom Navigation --}}
    <x-app-bottom-nav />
</div>
