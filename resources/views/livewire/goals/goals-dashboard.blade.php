<div class="min-h-screen-safe flex flex-col w-full max-w-full">
    <x-app-header title="Sistema de Objetivos Financieros" active="goals">
        <x-slot:actions>
            <x-button wire:click="openCreateModal" variant="primary" size="sm" class="min-h-[44px] px-3 sm:px-4">
                <span>+ Nueva Meta</span>
            </x-button>
        </x-slot:actions>
    </x-app-header>

    {{-- Main Container --}}
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 space-y-6">
        {{-- Flash Feedback Notification --}}
        @if ($feedbackMessage)
            <x-alert wire:key="goals-feedback-{{ md5($feedbackMessage) }}" :variant="$feedbackType ?? 'info'" :dismissible="true">
                <span>{{ $feedbackMessage }}</span>
            </x-alert>
        @endif

        {{-- Financial Health Debt Shield Banner --}}
        @if ($overview->hasActiveUncoveredDebts)
            <x-alert variant="warning">
                <div class="space-y-1">
                    <div class="font-bold tracking-tight text-amber-200 flex items-center gap-2">
                        <span>ESCUDO DE SALUD FINANCIERA ACTIVO</span>
                        <x-badge variant="warning" size="xs">Prioridad Deudas</x-badge>
                    </div>
                    <p class="text-xs text-amber-300/90 leading-relaxed">
                        Tienes obligaciones de deuda activas o pagos mínimos pendientes en este período. El sistema bloquea temporalmente los aportes a sobres de ahorro para evitar fuga de capital y protegerte contra intereses.
                    </p>
                </div>
            </x-alert>
        @endif

        {{-- Top Summary KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-card>
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider">Total Acumulado en Sobres</div>
                        <div class="text-2xl font-black text-white font-mono mt-1 tabular-nums">
                            ${{ number_format((float) $overview->totalSavedInGoals, 2) }}
                        </div>
                    </div>
                    <div class="p-3 bg-emerald-950/60 border border-emerald-800/40 rounded-2xl text-emerald-400">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                        </svg>
                    </div>
                </div>
            </x-card>

            <x-card>
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider">Metas en Marcha</div>
                        <div class="text-2xl font-black text-white font-mono mt-1 tabular-nums">
                            {{ $overview->activeGoalsCount }}
                        </div>
                    </div>
                    <div class="p-3 bg-indigo-950/60 border border-indigo-800/40 rounded-2xl text-indigo-400">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                    </div>
                </div>
            </x-card>

            <x-card>
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs font-semibold text-zinc-400 uppercase tracking-wider">Metas Completadas</div>
                        <div class="text-2xl font-black text-emerald-400 font-mono mt-1 tabular-nums">
                            {{ $overview->completedGoalsCount }}
                        </div>
                    </div>
                    <div class="p-3 bg-zinc-800/60 border border-zinc-700/40 rounded-2xl text-zinc-300">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Monthly Revenue Target Card (when configured) --}}
        @if ($overview->monthlyRevenueGoal)
            @php($rev = $overview->monthlyRevenueGoal)
            <x-card>
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-white tracking-tight">{{ $rev['name'] }}</h2>
                                <x-badge variant="info" size="xs">Facturación Mensual · {{ $rev['currency_code'] }}</x-badge>
                                @if ($rev['pacing_status'] === 'ahead')
                                    <x-badge variant="success" size="xs">Sobre la Meta</x-badge>
                                @elseif ($rev['pacing_status'] === 'delayed')
                                    <x-badge variant="warning" size="xs">Bajo el Ritmo</x-badge>
                                @else
                                    <x-badge variant="info" size="xs">En Ritmo</x-badge>
                                @endif
                            </div>
                            <p class="text-xs text-zinc-400 mt-1">
                                Día {{ $rev['day_of_month'] }} de {{ $rev['days_in_month'] }} · Quedan {{ $rev['days_remaining'] }} días en el mes
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <x-button wire:click="openEditGoalModal({{ $rev['id'] }})" variant="ghost" size="xs" class="min-h-[36px]">
                                Editar
                            </x-button>
                            <x-button
                                wire:click="deleteGoal({{ $rev['id'] }})"
                                wire:confirm="¿Deseas eliminar esta meta de ingresos mensuales?"
                                variant="ghost"
                                size="xs"
                                class="min-h-[36px] text-rose-400 hover:text-rose-300"
                            >
                                Eliminar
                            </x-button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="p-3 bg-zinc-800/40 border border-zinc-800 rounded-xl">
                            <span class="text-xs text-zinc-400 block">Ingreso actual del mes</span>
                            <span class="font-bold text-white font-mono tabular-nums text-base">{{ number_format((float) $rev['current_revenue'], 2) }} {{ $rev['currency_code'] }}</span>
                        </div>
                        <div class="p-3 bg-zinc-800/40 border border-zinc-800 rounded-xl">
                            <span class="text-xs text-zinc-400 block">Objetivo mensual</span>
                            <span class="font-bold text-indigo-300 font-mono tabular-nums text-base">{{ number_format((float) $rev['monthly_target'], 2) }} {{ $rev['currency_code'] }}</span>
                        </div>
                        <div class="p-3 bg-zinc-800/40 border border-zinc-800 rounded-xl">
                            <span class="text-xs text-zinc-400 block">Ritmo diario requerido</span>
                            <span class="font-bold text-emerald-400 font-mono tabular-nums text-base">{{ number_format((float) $rev['required_daily_rate'], 2) }} {{ $rev['currency_code'] }}/día</span>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div class="flex justify-between text-xs text-zinc-400">
                            <span>Progreso de ingresos</span>
                            <span class="font-bold text-indigo-300 tabular-nums">{{ $rev['completion_percent'] }}%</span>
                        </div>
                        <x-progress :value="min(100, (float) $rev['completion_percent'])" max="100" variant="primary" />
                    </div>
                </div>
            </x-card>
        @endif

        {{-- Sinking Funds (Sobres de Ahorro para Compras) --}}
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-white tracking-tight">Sobres de Ahorro y Metas de Compra</h2>
                    <p class="text-xs text-zinc-400">Fondo acumulativo con cálculo de cuota mensual y fecha proyectada dinámica.</p>
                </div>

                @if ($archivedGoals->isNotEmpty())
                    <x-button wire:click="$toggle('showArchived')" variant="ghost" size="sm" class="border border-zinc-700 min-h-[44px]">
                        @if ($showArchived)
                            <span>Ocultar archivadas ({{ $archivedGoals->count() }})</span>
                        @else
                            <span>Ver archivadas ({{ $archivedGoals->count() }})</span>
                        @endif
                    </x-button>
                @endif
            </div>

            @if (empty($overview->sinkingFundGoals))
                <x-card>
                    <div class="text-center py-8 space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-zinc-800/80 border border-zinc-700/60 flex items-center justify-center text-zinc-400">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-white">No tienes metas de ahorro registradas</h3>
                        <p class="text-xs text-zinc-400 max-w-sm mx-auto">
                            Comienza fijando un objetivo tangible como una laptop, fondo de emergencia o vacaciones para que el sistema calcule tu cuota periódica.
                        </p>
                        <x-button wire:click="openCreateModal" variant="primary" size="sm" class="min-h-[44px]">
                            Crear Primer Sobre
                        </x-button>
                    </div>
                </x-card>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach ($overview->sinkingFundGoals as $goal)
                        @php($hasHistory = ! empty($goal['recent_contributions']) || (float) $goal['current_amount'] > 0)
                        <x-card wire:key="goal-card-{{ $goal['id'] }}" class="relative overflow-hidden {{ $simulatingGoalId === $goal['id'] ? 'ring-2 ring-indigo-500/80' : '' }}">
                            <div class="space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-base font-bold text-white tracking-tight">{{ $goal['name'] }}</h3>
                                            @if ($goal['status'] === 'completed')
                                                <x-badge variant="success" size="xs">Completada</x-badge>
                                            @elseif ($goal['pacing_status'] === 'ahead')
                                                <x-badge variant="success" size="xs">Adelantada</x-badge>
                                            @elseif ($goal['pacing_status'] === 'delayed')
                                                <x-badge variant="warning" size="xs">Retrasada</x-badge>
                                            @else
                                                <x-badge variant="info" size="xs">En Ritmo</x-badge>
                                            @endif
                                        </div>
                                        <div class="text-xs text-zinc-400 mt-0.5">
                                            Fecha Límite: <span class="font-medium text-zinc-300">{{ $goal['target_date'] }}</span>
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <div class="text-xl font-black text-white font-mono tabular-nums">
                                            ${{ number_format((float) $goal['current_amount'], 2) }}
                                        </div>
                                        <div class="text-xs text-zinc-400 tabular-nums">
                                            de ${{ number_format((float) $goal['target_amount'], 2) }} {{ $goal['currency_code'] }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Progress bar --}}
                                <div class="space-y-1">
                                    <div class="flex justify-between text-xs text-zinc-400">
                                        <span>Progreso acumulado</span>
                                        <span class="font-bold text-indigo-300 tabular-nums">{{ $goal['completion_percent'] }}%</span>
                                    </div>
                                    <x-progress :value="min(100, (float) $goal['completion_percent'])" max="100" variant="primary" />
                                </div>

                                {{-- Metric breakdown --}}
                                <div class="grid grid-cols-2 gap-3 p-3 bg-zinc-800/40 border border-zinc-800/80 rounded-xl text-xs">
                                    <div>
                                        <span class="text-zinc-400 block">Cuota mensual requerida:</span>
                                        <span class="font-bold text-white font-mono text-sm tabular-nums">${{ number_format((float) $goal['required_monthly_quota'], 2) }}</span>
                                    </div>
                                    <div>
                                        <span class="text-zinc-400 block">Fecha estimada de compra:</span>
                                        <span class="font-bold {{ $goal['pacing_status'] === 'delayed' ? 'text-amber-400' : 'text-emerald-400' }} font-mono text-sm tabular-nums">
                                            {{ $goal['projected_date'] }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Recent Contributions --}}
                                @if (! empty($goal['recent_contributions']))
                                    <div class="space-y-1.5 pt-1">
                                        <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Últimos aportes</div>
                                        <ul class="space-y-1 text-xs">
                                            @foreach (array_slice($goal['recent_contributions'], 0, 3) as $contrib)
                                                <li class="flex items-center justify-between gap-2 text-zinc-300 bg-zinc-950/40 px-2.5 py-1.5 rounded-lg">
                                                    <span class="truncate">{{ $contrib['notes'] ?: 'Aporte registrado' }} <span class="text-zinc-500">({{ $contrib['occurred_at'] }})</span></span>
                                                    <span class="font-mono font-semibold text-emerald-400 shrink-0 tabular-nums">+{{ number_format((float) $contrib['amount'], 2) }} {{ $goal['currency_code'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                {{-- Actions --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-zinc-800/80">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-button
                                            wire:click="selectGoalForSimulation({{ $goal['id'] }})"
                                            variant="neutral"
                                            size="sm"
                                            class="min-h-[44px]"
                                        >
                                            <span>Simular What-If</span>
                                        </x-button>
                                        <x-button
                                            wire:click="openEditGoalModal({{ $goal['id'] }})"
                                            variant="ghost"
                                            size="sm"
                                            class="min-h-[44px]"
                                        >
                                            <span>Editar</span>
                                        </x-button>
                                        <x-button
                                            wire:click="deleteGoal({{ $goal['id'] }})"
                                            wire:confirm="{{ $hasHistory ? 'Esta meta tiene aportes registrados. Se archivará para conservar el historial. ¿Continuar?' : '¿Deseas eliminar esta meta de forma permanente?' }}"
                                            variant="ghost"
                                            size="sm"
                                            class="min-h-[44px] text-rose-400 hover:text-rose-300"
                                        >
                                            <span>{{ $hasHistory ? 'Archivar' : 'Eliminar' }}</span>
                                        </x-button>
                                    </div>

                                    <div class="flex flex-col items-end">
                                        <x-button
                                            wire:click="openContributeModal({{ $goal['id'] }})"
                                            variant="primary"
                                            size="sm"
                                            class="min-h-[44px]"
                                            :disabled="$overview->hasActiveUncoveredDebts"
                                        >
                                            <span>Apartar Dinero</span>
                                        </x-button>
                                        @if ($overview->hasActiveUncoveredDebts)
                                            <span class="text-[11px] text-amber-400 mt-1">Bloqueado por deudas activas</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </x-card>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Archived Goals Drawer --}}
        @if ($showArchived && $archivedGoals->isNotEmpty())
            <x-card title="Metas Archivadas ({{ $archivedGoals->count() }})">
                <div class="divide-y divide-zinc-800/80">
                    @foreach ($archivedGoals as $arch)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="font-semibold text-zinc-200">{{ $arch->name }}</div>
                                <div class="text-xs text-zinc-400 tabular-nums">
                                    Acumulado: ${{ number_format((float) $arch->current_amount, 2) }} {{ $arch->currency_code }} · {{ $arch->contributions_count }} aportes registrados
                                </div>
                            </div>
                            <x-button wire:click="restoreGoal({{ $arch->id }})" variant="neutral" size="sm" class="min-h-[44px]">
                                Restaurar
                            </x-button>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif

        {{-- Interactive What-If Simulation Playground Component --}}
        @if ($simulationResult && $simulatingGoalId)
            <div id="what-if-playground" class="scroll-mt-20">
                <x-card class="border-indigo-500/40 bg-zinc-900/95 shadow-xl">
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-zinc-800 pb-3">
                            <div class="flex items-center gap-2">
                                <div class="p-2 rounded-xl bg-indigo-950/80 border border-indigo-700/60 text-indigo-400">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-white tracking-tight">Simulador Interactivo "What-If"</h3>
                                    <p class="text-xs text-zinc-400">Proyección en tiempo real: prueba aportes hipotéticos y observa cómo cambia tu fecha límite.</p>
                                </div>
                            </div>

                            @if ($simulationResult['is_accelerated'])
                                <x-badge variant="success" size="lg">
                                    ¡Adelanto de {{ abs($simulationResult['months_difference']) }} meses!
                                </x-badge>
                            @elseif ($simulationResult['is_delayed'])
                                <x-badge variant="warning" size="lg">
                                    Retraso de {{ abs($simulationResult['months_difference']) }} meses
                                </x-badge>
                            @else
                                <x-badge variant="info" size="lg">Fecha Estable</x-badge>
                            @endif
                        </div>

                        {{-- Simulator Reactive Inputs --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-zinc-300 mb-1">
                                    Aporte Mensual Simulado ($)
                                </label>
                                <x-input
                                    wire:model.live.debounce.300ms="simulatedMonthly"
                                    type="number"
                                    step="10"
                                    min="1"
                                    placeholder="100.00"
                                    class="font-mono tabular-nums text-lg font-bold"
                                />
                                <span class="text-[11px] text-zinc-400 mt-1 block">
                                    Cambia este valor para simular meses flojos ($100) o meses fuertes ($500).
                                </span>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-zinc-300 mb-1">
                                    Aporte Extraordinario Inmediato ($)
                                </label>
                                <x-input
                                    wire:model.live.debounce.300ms="simulatedOneOff"
                                    type="number"
                                    step="50"
                                    min="0"
                                    placeholder="0.00"
                                    class="font-mono tabular-nums text-lg font-bold"
                                />
                                <span class="text-[11px] text-zinc-400 mt-1 block">
                                    ¿Qué pasa si entra un bono puntual hoy a la meta?
                                </span>
                            </div>
                        </div>

                        {{-- Simulation Comparison Results --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 bg-zinc-950/70 border border-zinc-800 rounded-2xl text-center">
                            <div>
                                <div class="text-xs text-zinc-400">Fecha Proyectada Base</div>
                                <div class="text-base font-bold text-zinc-300 font-mono mt-0.5">
                                    {{ $simulationResult['baseline_completion_date'] }}
                                </div>
                                <div class="text-[11px] text-zinc-400">({{ $simulationResult['baseline_months'] }} meses)</div>
                            </div>

                            <div class="border-y sm:border-y-0 sm:border-x border-zinc-800/80 py-2 sm:py-0">
                                <div class="text-xs font-semibold text-indigo-300">Nueva Fecha Simulada</div>
                                <div class="text-lg font-black {{ $simulationResult['is_delayed'] ? 'text-amber-400' : 'text-emerald-400' }} font-mono mt-0.5">
                                    {{ $simulationResult['simulated_completion_date'] }}
                                </div>
                                <div class="text-[11px] font-medium {{ $simulationResult['is_delayed'] ? 'text-amber-300' : 'text-emerald-300' }}">
                                    ({{ $simulationResult['simulated_months'] }} meses)
                                </div>
                            </div>

                            <div>
                                <div class="text-xs text-zinc-400">Impacto en Calendario</div>
                                <div class="text-base font-black font-mono mt-0.5 {{ $simulationResult['is_delayed'] ? 'text-amber-400' : ($simulationResult['is_accelerated'] ? 'text-emerald-400' : 'text-zinc-300') }}">
                                    @if ($simulationResult['is_accelerated'])
                                        -{{ abs($simulationResult['months_difference']) }} meses
                                    @elseif ($simulationResult['is_delayed'])
                                        +{{ abs($simulationResult['months_difference']) }} meses
                                    @else
                                        Sin variación
                                    @endif
                                </div>
                                <div class="text-[11px] text-zinc-400">Respecto al plan original</div>
                            </div>
                        </div>
                    </div>
                </x-card>
            </div>
        @endif
    </div>

    {{-- Create / Edit Goal Modal --}}
    @if ($showCreateModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs animate-in fade-in duration-150"
            x-data
            x-on:keydown.escape.window="$wire.set('showCreateModal', false)"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-3xl w-full max-w-lg p-6 space-y-4 shadow-2xl max-h-[92vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white tracking-tight">
                        {{ $editingGoalId ? 'Editar Meta Financiera' : 'Nueva Meta Financiera' }}
                    </h3>
                    <button type="button" wire:click="$set('showCreateModal', false)" aria-label="Cerrar modal" class="text-zinc-400 hover:text-white p-2 min-h-[44px] min-w-[44px] flex items-center justify-center">✕</button>
                </div>

                <form wire:submit="saveGoal" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-zinc-300 mb-1">Tipo de Meta</label>
                            <select wire:model.live="type" class="w-full bg-zinc-800 border border-zinc-700 text-white text-sm rounded-xl px-3 py-2.5 min-h-[44px] outline-none focus:border-indigo-500">
                                <option value="target_amount">Sobre de Ahorro (Monto Objetivo)</option>
                                <option value="monthly_revenue">Facturación / Ingreso Mensual</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-zinc-300 mb-1">Moneda</label>
                            <select wire:model="currencyCode" class="w-full bg-zinc-800 border border-zinc-700 text-white text-sm rounded-xl px-3 py-2.5 min-h-[44px] outline-none focus:border-indigo-500">
                                <option value="USD">USD ($ Dólares)</option>
                                <option value="VES">VES (Bs Bolívares)</option>
                                <option value="COP">COP ($ Pesos)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-300 mb-1">Nombre del Sobre o Meta</label>
                        <x-input wire:model="name" placeholder="Ej. Laptop nueva M4, Meta Freelance" />
                        @error('name') <span class="text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    @if ($type === 'target_amount')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-zinc-300 mb-1">Monto Objetivo ({{ $currencyCode }})</label>
                                <x-input wire:model="targetAmount" type="number" step="0.01" placeholder="3000.00" class="font-mono tabular-nums" />
                                @error('targetAmount') <span class="text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-zinc-300 mb-1">Fecha Límite</label>
                                <x-input wire:model="targetDate" type="date" />
                                @error('targetDate') <span class="text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-zinc-300 mb-1">Cuota Mensual Planificada (opcional)</label>
                            <x-input wire:model="plannedMonthlyQuota" type="number" step="0.01" placeholder="Calculada automáticamente si está vacía" class="font-mono tabular-nums" />
                            <span class="text-[10px] text-zinc-400 mt-0.5 block">Si la dejas vacía, el sistema la calcula dividiendo entre los meses restantes.</span>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-zinc-300 mb-1">Objetivo de Ingreso Mensual ({{ $currencyCode }})</label>
                            <x-input wire:model="monthlyTarget" type="number" step="0.01" placeholder="4500.00" class="font-mono tabular-nums" />
                            @error('monthlyTarget') <span class="text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-zinc-300 mb-1">Notas o Propósito (opcional)</label>
                        <x-textarea wire:model="notes" rows="2" placeholder="Detalles de la compra o cliente objetivo..." />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-zinc-800">
                        <x-button wire:click="$set('showCreateModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            {{ $editingGoalId ? 'Guardar Cambios' : 'Guardar Meta' }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Contribute to Goal Modal --}}
    @if ($showContributeModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs animate-in fade-in duration-150"
            x-data
            x-on:keydown.escape.window="$wire.set('showContributeModal', false)"
        >
            <div class="bg-zinc-900 border border-zinc-800 rounded-3xl w-full max-w-md p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between pb-3 border-b border-zinc-800">
                    <h3 class="text-lg font-bold text-white tracking-tight">Apartar Dinero en Sobre</h3>
                    <button type="button" wire:click="$set('showContributeModal', false)" aria-label="Cerrar modal" class="text-zinc-400 hover:text-white p-2 min-h-[44px] min-w-[44px] flex items-center justify-center">✕</button>
                </div>

                <form wire:submit="contribute" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-zinc-300 mb-1">Monto a Apartar</label>
                        <x-input
                            wire:model="contributionAmount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="100.00"
                            class="font-mono tabular-nums text-lg font-bold"
                            autofocus
                        />
                        @error('contributionAmount') <span class="text-rose-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    @if ($accounts->isNotEmpty())
                        <div>
                            <label class="block text-xs font-semibold text-zinc-300 mb-1">Descontar de Cuenta (opcional)</label>
                            <select wire:model="contributionAccountId" class="w-full bg-zinc-800 border border-zinc-700 text-white text-sm rounded-xl px-3 py-2.5 min-h-[44px] outline-none focus:border-indigo-500">
                                <option value="">Solo registro virtual en sobre</option>
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ number_format((float) $acc->opening_balance, 2) }} {{ $acc->currency_code }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-semibold text-zinc-300 mb-1">Nota del Aporte (opcional)</label>
                        <x-input wire:model="contributionNotes" placeholder="Ej. Ahorro de la primera quincena" />
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-zinc-800">
                        <x-button wire:click="$set('showContributeModal', false)" type="button" variant="neutral" class="min-h-[44px]">
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" class="min-h-[44px]">
                            Confirmar Aporte
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Mobile Bottom Navigation --}}
    <x-app-bottom-nav />
</div>
