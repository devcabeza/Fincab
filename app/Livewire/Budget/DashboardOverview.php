<?php

declare(strict_types=1);

namespace App\Livewire\Budget;

use App\Application\Budget\Actions\CalculateBudgetWaterfallAction;
use App\Application\Budget\Actions\CloneBudgetPeriodAction;
use App\Application\Budget\Actions\CreateBudgetItemAction;
use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Application\Budget\Actions\GetCashFlowSummaryAction;
use App\Application\Budget\Actions\UpdateBudgetItemAction;
use App\Application\Budget\DTOs\CalculateBudgetWaterfallDTO;
use App\Application\Budget\DTOs\CloneBudgetPeriodDTO;
use App\Application\Budget\DTOs\CreateBudgetItemDTO;
use App\Application\Budget\DTOs\GetCashFlowSummaryDTO;
use App\Application\Budget\DTOs\UpdateBudgetItemDTO;
use App\Domain\Budget\Enums\DebtStrategy;
use App\Domain\Budget\Enums\SplitMode;
use App\Domain\Budget\Exceptions\BudgetPeriodAlreadyExistsException;
use App\Domain\Budget\Exceptions\DiscretionaryExpenseBlockedException;
use App\Domain\Budget\Services\DebtPrioritizer;
use App\Domain\Budget\Services\QuincenaCalculator;
use App\Livewire\Concerns\ManagesBudgetBuckets;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\CurrencyRate;
use App\Models\Debt;
use App\Models\FinancialTransaction;
use App\Models\Workspace;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Panel Presupuestario | Fincab')]
class DashboardOverview extends Component
{
    use ManagesBudgetBuckets;

    public ?int $selectedWorkspaceId = null;

    public ?int $selectedPeriodId = null;

    public string $selectedQuincena = 'q1';

    public string $queueFilter = 'pending';

    public ?string $feedbackMessage = null;

    public string $quickTitle = '';

    public string $quickAmount = '';

    public string $quickCurrency = 'USD';

    public string $quickRateSource = 'bcv';

    public string $quickLocalAmount = '';

    public string $quickManualQuote = '';

    public ?int $quickDebtId = null;

    public ?int $quickAccountId = null;

    public ?int $quickBucketId = null;

    public string $quickItemType = 'expense';

    public string $quickSplitMode = 'equal';

    public string $quickStatus = 'paid';

    public string $quickJustification = '';

    public bool $quickIsRecurring = false;

    public string $cloneTargetPeriod = '';

    public bool $showQuickEntryModal = false;

    public bool $showCloneModal = false;

    public function mount(EnsureCurrentBudgetPeriodAction $ensurePeriodAction): void
    {
        $this->selectedQuincena = now()->day <= 15 ? 'q1' : 'q2';
        $this->cloneTargetPeriod = now()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d');

        $user = Auth::user();
        if ($user) {
            $workspace = $user->workspaces()->first();
            if (! $workspace) {
                $workspace = Workspace::query()->create([
                    'owner_id' => $user->id,
                    'name' => 'Finanzas Personales',
                    'type' => 'personal',
                    'base_currency' => 'USD',
                ]);
            }

            $this->selectedWorkspaceId = $workspace->id;

            $period = $ensurePeriodAction->execute($workspace->id);

            $this->selectedPeriodId = $period->id;
        }
    }

    public function switchWorkspace(int $workspaceId, EnsureCurrentBudgetPeriodAction $ensurePeriodAction): void
    {
        $user = Auth::user();
        if (! $user || ! $user->workspaces()->where('id', $workspaceId)->exists()) {
            return;
        }

        $this->selectedWorkspaceId = $workspaceId;
        $period = $ensurePeriodAction->execute($workspaceId);

        $this->selectedPeriodId = $period->id;
        $this->feedbackMessage = null;
    }

    public function switchPeriod(int $periodId): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $exists = BudgetPeriod::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->where('id', $periodId)
            ->exists();

        if ($exists) {
            $this->selectedPeriodId = $periodId;
            $this->feedbackMessage = null;
        }
    }

    public function switchQuincena(string $quincena): void
    {
        if (in_array($quincena, ['q1', 'q2', 'all'], true)) {
            $this->selectedQuincena = $quincena;
        }
    }

    public function setQueueFilter(string $filter): void
    {
        if (in_array($filter, ['pending', 'paid', 'all'], true)) {
            $this->queueFilter = $filter;
        }
    }

    public function openQuickEntry(?int $bucketId = null): void
    {
        $this->resetErrorBag();
        $this->quickTitle = '';
        $this->quickAmount = '';
        $this->quickLocalAmount = '';
        $this->quickManualQuote = '';
        $this->quickCurrency = 'USD';
        $this->quickRateSource = 'bcv';
        $this->quickDebtId = null;
        $this->quickAccountId = null;
        $this->quickBucketId = $bucketId;
        $this->quickItemType = 'expense';
        $this->quickSplitMode = in_array($this->selectedQuincena, ['q1', 'q2'], true)
            ? $this->selectedQuincena
            : 'equal';
        $this->quickStatus = 'paid';
        $this->quickJustification = '';
        $this->quickIsRecurring = false;
        $this->showQuickEntryModal = true;
    }

    public function toggleItemStatus(int $itemId, UpdateBudgetItemAction $updateAction): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        /** @var BudgetItem|null $item */
        $item = BudgetItem::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->find($itemId);

        if (! $item) {
            return;
        }

        $nextStatus = $item->status === 'paid' ? 'pending' : 'paid';

        $updateAction->execute(new UpdateBudgetItemDTO(
            budgetItemId: $item->id,
            status: $nextStatus,
        ));

        $this->feedbackMessage = $nextStatus === 'paid'
            ? "Pago confirmado: \"{$item->title}\"."
            : "Partida devuelta a pendiente: \"{$item->title}\".";

        $this->dispatch('budget-item-updated');
    }

    public function recalculateWaterfall(CalculateBudgetWaterfallAction $action): void
    {
        if ($this->selectedPeriodId) {
            $action->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $this->selectedPeriodId,
            ));
            $this->feedbackMessage = 'Cascada presupuestaria recalculada.';
        }
    }

    public function updatedQuickCurrency(string $val): void
    {
        if ($val === 'VES' && ! in_array($this->quickRateSource, ['bcv', 'paralelo', 'binance', 'manual'], true)) {
            $this->quickRateSource = 'bcv';
        } elseif ($val === 'COP' && ! in_array($this->quickRateSource, ['official', 'binance', 'manual'], true)) {
            $this->quickRateSource = 'official';
        }

        $this->syncQuickAmountsAfterRateChange();
    }

    public function updatedQuickLocalAmount(string $val): void
    {
        $this->recalculateQuickFromLocalAmount();
    }

    public function selectQuickRateSource(string $source): void
    {
        $this->quickRateSource = $source;
        $this->syncQuickAmountsAfterRateChange();
    }

    public function updatedQuickRateSource(string $val): void
    {
        $this->syncQuickAmountsAfterRateChange();
    }

    public function updatedQuickManualQuote(string $val): void
    {
        $this->syncQuickAmountsAfterRateChange();
    }

    public function updatedQuickAccountId(?int $val): void
    {
        if (! $val || ! $this->selectedWorkspaceId) {
            $this->quickCurrency = 'USD';

            return;
        }

        /** @var Account|null $account */
        $account = Account::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->find($val);

        if (! $account) {
            return;
        }

        if ($account->currency_code !== 'USD') {
            $this->quickCurrency = $account->currency_code;

            if ($this->quickCurrency === 'VES' && ! in_array($this->quickRateSource, ['bcv', 'paralelo', 'binance', 'manual'], true)) {
                $this->quickRateSource = 'bcv';
            } elseif ($this->quickCurrency === 'COP' && ! in_array($this->quickRateSource, ['official', 'binance', 'manual'], true)) {
                $this->quickRateSource = 'official';
            }

            $this->syncQuickAmountsAfterRateChange();
        } else {
            $this->quickCurrency = 'USD';
        }
    }

    private function syncQuickAmountsAfterRateChange(): void
    {
        $rate = $this->getQuickExchangeRate();
        if (! $rate || (float) $rate <= 0) {
            return;
        }

        if (! empty($this->quickLocalAmount) && is_numeric($this->quickLocalAmount) && (float) $this->quickLocalAmount > 0) {
            $this->quickAmount = bcdiv((string) $this->quickLocalAmount, $this->toNumeric($rate), 2);
        } elseif (! empty($this->quickAmount) && is_numeric($this->quickAmount) && (float) $this->quickAmount > 0) {
            $this->quickLocalAmount = bcmul((string) $this->quickAmount, $this->toNumeric($rate), 2);
        }
    }

    public function getQuickExchangeRate(): ?string
    {
        if ($this->quickCurrency === 'USD') {
            return '1.00';
        }

        if ($this->quickRateSource === 'manual') {
            return is_numeric($this->quickManualQuote) && (float) $this->quickManualQuote > 0 ? (string) $this->quickManualQuote : null;
        }

        $quote = CurrencyRate::getQuote($this->quickCurrency, 'USD', $this->quickRateSource);
        if ($quote === null && $this->quickCurrency === 'COP') {
            $quote = CurrencyRate::getQuote('COP', 'USD', 'official') ?? CurrencyRate::getQuote('COP', 'USD', 'binance');
        }

        return $quote;
    }

    public function recalculateQuickFromLocalAmount(): void
    {
        if ($this->quickCurrency === 'USD') {
            return;
        }

        if (empty($this->quickLocalAmount) || ! is_numeric($this->quickLocalAmount) || (float) $this->quickLocalAmount <= 0) {
            return;
        }

        $rate = $this->getQuickExchangeRate();
        if ($rate && (float) $rate > 0) {
            $this->quickAmount = bcdiv((string) $this->quickLocalAmount, $rate, 2);
        }
    }

    public function saveQuickEntry(CreateBudgetItemAction $createAction, QuincenaCalculator $quincenaCalculator): void
    {
        $this->validate([
            'quickTitle' => 'required|string|max:255',
            'quickAmount' => 'required|numeric|gt:0',
            'quickItemType' => 'required|in:expense,income',
            'quickSplitMode' => 'required|in:equal,q1,q2',
            'quickStatus' => 'required|in:paid,pending',
        ], [
            'quickTitle.required' => 'El título es obligatorio.',
            'quickAmount.required' => 'El monto debe ser mayor a 0.',
            'quickAmount.gt' => 'El monto debe ser mayor a 0.',
        ]);

        if (! $this->selectedWorkspaceId || ! $this->selectedPeriodId) {
            return;
        }

        $amount = is_numeric($this->quickAmount) ? bcadd((string) $this->quickAmount, '0', 8) : '0.00000000';

        $split = match ($this->quickSplitMode) {
            'q1' => ['q1' => $amount, 'q2' => '0.00000000'],
            'q2' => ['q1' => '0.00000000', 'q2' => $amount],
            default => $quincenaCalculator->calculateSplit($amount, SplitMode::Equal),
        };

        $bucketId = $this->quickBucketId;
        if ($bucketId !== null && $this->quickItemType === 'expense') {
            $validBucket = BudgetBucket::query()
                ->where('budget_period_id', $this->selectedPeriodId)
                ->where('id', $bucketId)
                ->exists();
            if (! $validBucket) {
                $bucketId = null;
            }
        } else {
            $bucketId = null;
        }

        $accountId = $this->quickAccountId;
        if ($accountId !== null) {
            $validAccount = Account::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('id', $accountId)
                ->exists();
            if (! $validAccount) {
                $accountId = null;
            }
        }

        $debtId = $this->quickDebtId;
        if ($debtId !== null && $this->quickItemType === 'expense') {
            $validDebt = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('id', $debtId)
                ->exists();
            if (! $validDebt) {
                $debtId = null;
            }
        } else {
            $debtId = null;
        }

        try {
            $created = $createAction->execute(new CreateBudgetItemDTO(
                workspaceId: $this->selectedWorkspaceId,
                budgetPeriodId: $this->selectedPeriodId,
                budgetBucketId: $bucketId,
                title: trim($this->quickTitle),
                itemType: $this->quickItemType,
                splitMode: $this->quickSplitMode === 'equal' ? 'equal' : 'manual',
                amountQ1: $split['q1'],
                amountQ2: $split['q2'],
                status: $this->quickStatus,
                debtId: $debtId,
                accountId: $accountId,
                isRecurring: $this->quickIsRecurring,
                referenceDate: now()->toDateTimeImmutable(),
                justification: trim($this->quickJustification) !== '' ? trim($this->quickJustification) : null,
            ));
        } catch (DiscretionaryExpenseBlockedException $e) {
            $this->addError('quickTitle', $e->getMessage());

            return;
        }

        $this->feedbackMessage = "Registrado: \"{$created->title}\".";

        $this->reset([
            'quickTitle',
            'quickAmount',
            'quickDebtId',
            'quickAccountId',
            'quickBucketId',
            'quickIsRecurring',
            'quickCurrency',
            'quickRateSource',
            'quickLocalAmount',
            'quickManualQuote',
            'quickJustification',
            'showQuickEntryModal',
        ]);
        $this->quickItemType = 'expense';
        $this->quickSplitMode = 'equal';
        $this->quickStatus = 'paid';

        $this->dispatch('budget-item-updated');
    }

    #[On('budget-item-updated')]
    #[On('account-updated')]
    public function refreshMetrics(): void
    {
        // Re-renders with fresh metrics
    }

    public function cloneMonth(CloneBudgetPeriodAction $action): void
    {
        $this->validate([
            'cloneTargetPeriod' => 'required|date_format:Y-m-d',
        ], [
            'cloneTargetPeriod.required' => 'La fecha de inicio del nuevo mes es obligatoria.',
        ]);

        if ($this->selectedPeriodId) {
            try {
                $newPeriod = $action->execute(new CloneBudgetPeriodDTO(
                    sourcePeriodId: $this->selectedPeriodId,
                    targetPeriodStart: $this->cloneTargetPeriod,
                ));

                $this->selectedPeriodId = $newPeriod->id;
                $this->feedbackMessage = 'Nuevo período mensual creado.';
                $this->reset(['showCloneModal']);
                $this->cloneTargetPeriod = now()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d');
            } catch (BudgetPeriodAlreadyExistsException $e) {
                $this->addError('cloneTargetPeriod', $e->getMessage());
            }
        }
    }

    public function render(
        GetCashFlowSummaryAction $cashFlowAction,
        CalculateBudgetWaterfallAction $waterfallAction,
        DebtPrioritizer $debtPrioritizer,
    ): View {
        $user = Auth::user();
        $workspaces = $user ? $user->workspaces()->get() : collect();

        $currentWorkspace = $workspaces->firstWhere('id', $this->selectedWorkspaceId) ?? $workspaces->first();

        $periods = collect();
        $debts = collect();
        $accounts = collect();
        $recentTransactions = collect();

        if ($currentWorkspace instanceof Workspace) {
            $periods = BudgetPeriod::query()
                ->where('workspace_id', $currentWorkspace->id)
                ->orderByDesc('period_start')
                ->get();
            $debts = Debt::query()
                ->where('workspace_id', $currentWorkspace->id)
                ->where('is_active', true)
                ->get();
            $accounts = Account::query()
                ->where('workspace_id', $currentWorkspace->id)
                ->where('is_active', true)
                ->orderBy('currency_code')
                ->orderBy('name')
                ->get();
            $recentTransactions = FinancialTransaction::query()
                ->where('workspace_id', $currentWorkspace->id)
                ->with(['account', 'budgetItem', 'debt'])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get();
        }

        $currentPeriod = $periods->firstWhere('id', $this->selectedPeriodId) ?? $periods->first();

        $totalInitialDebt = '0.00000000';
        $totalCurrentDebt = '0.00000000';
        $debtsForSort = [];
        foreach ($debts as $debt) {
            $totalInitialDebt = bcadd($totalInitialDebt, $this->toNumeric($debt->initial_balance), 8);
            $totalCurrentDebt = bcadd($totalCurrentDebt, $this->toNumeric($debt->current_balance), 8);
            $debtsForSort[] = [
                'id' => (int) $debt->id,
                'current_balance' => $this->toNumeric($debt->current_balance),
                'annual_interest_rate' => $this->toNumeric($debt->annual_interest_rate),
            ];
        }

        $debtProgressPercent = bccomp($totalInitialDebt, '0', 8) > 0
            ? (float) bcdiv(bcmul(bcsub($totalInitialDebt, $totalCurrentDebt, 8), '100', 8), $totalInitialDebt, 2)
            : 0.0;

        $strategyValue = $currentPeriod instanceof BudgetPeriod
            ? (string) ($currentPeriod->debt_strategy ?? 'avalanche')
            : 'avalanche';
        $strategy = DebtStrategy::tryFrom($strategyValue) ?? DebtStrategy::Avalanche;
        $prioritizedDebts = $debtPrioritizer->prioritize($debtsForSort, $strategy);
        $prioritizedDebtIds = array_column($prioritizedDebts, 'id');

        $orderedDebts = $debts->sortBy(function (Debt $debt) use ($prioritizedDebtIds): int {
            $pos = array_search((int) $debt->id, $prioritizedDebtIds, true);

            return $pos === false ? PHP_INT_MAX : $pos;
        })->values();

        $totalLiquidCash = '0.00000000';
        $accountSummaries = [];
        foreach ($accounts as $acc) {
            $usdBal = $this->toNumeric($acc->getBalanceInUsd());
            $totalLiquidCash = bcadd($totalLiquidCash, $usdBal, 8);
            $accountSummaries[] = [
                'id' => $acc->id,
                'name' => $acc->name,
                'currency' => $acc->currency_code,
                'native_balance' => $this->toNumeric($acc->opening_balance),
                'usd_balance' => $usdBal,
            ];
        }

        $cashFlowSummary = null;
        $waterfallResult = null;
        $bucketsWithProgress = [];
        $periodBuckets = collect();

        $scopeIncomePlanned = '0.00000000';
        $scopeIncomeCollected = '0.00000000';
        $scopePaidExpenses = '0.00000000';
        $scopePendingExpenses = '0.00000000';
        $scopePendingCount = 0;
        $scopePaidCount = 0;
        $quincenaItems = collect();

        if ($currentPeriod instanceof BudgetPeriod) {
            $cashFlowSummary = $cashFlowAction->execute(new GetCashFlowSummaryDTO(
                budgetPeriodId: $currentPeriod->id,
                referenceDate: now()->toDateTimeImmutable(),
            ));

            $waterfallResult = $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $currentPeriod->id,
            ));

            $currentPeriod->load([
                'buckets' => fn ($q) => $q->orderBy('priority'),
                'buckets.items',
                'items.budgetBucket',
                'items.account',
                'items.debt',
            ]);

            $periodBuckets = $currentPeriod->buckets;

            foreach ($currentPeriod->buckets as $bucket) {
                $spent = '0.00000000';
                $paidInBucket = '0.00000000';
                $pendingInBucket = '0.00000000';

                foreach ($bucket->items as $item) {
                    if ($item->item_type !== 'expense') {
                        continue;
                    }
                    $total = bcadd($this->toNumeric($item->amount_q1), $this->toNumeric($item->amount_q2), 8);
                    $spent = bcadd($spent, $total, 8);
                    if ($item->status === 'paid') {
                        $paidInBucket = bcadd($paidInBucket, $total, 8);
                    } else {
                        $pendingInBucket = bcadd($pendingInBucket, $total, 8);
                    }
                }

                $allocationPercent = $this->toNumeric($bucket->allocation_percent);
                $waterfallIncome = $this->toNumeric($waterfallResult->totalIncome);
                if ($bucket->key === 'essentials') {
                    $limit = bccomp($allocationPercent, '0', 8) > 0 && bccomp($waterfallIncome, '0', 8) > 0
                        ? bcdiv(bcmul($waterfallIncome, $allocationPercent, 8), '100', 8)
                        : $spent;
                } elseif ($bucket->key === 'debts') {
                    $limit = bcadd(
                        $this->toNumeric($waterfallResult->minimumDebtsAmount),
                        $this->toNumeric($waterfallResult->acceleratorAmount),
                        8
                    );
                } else {
                    $limit = $this->toNumeric($waterfallResult->bucketLimits[$bucket->key] ?? '0.00000000');
                }

                $percent = bccomp($limit, '0', 8) > 0
                    ? (float) bcdiv(bcmul($spent, '100', 8), $limit, 2)
                    : (bccomp($spent, '0', 8) > 0 ? 100.0 : 0.0);

                $remaining = bcsub($limit, $spent, 8);
                $isBlocked = $bucket->key === 'discretionary' && $cashFlowSummary->isLeisureBlocked;

                $bucketsWithProgress[] = [
                    'id' => $bucket->id,
                    'key' => $bucket->key,
                    'name' => $bucket->name,
                    'allocation_percent' => (float) $bucket->allocation_percent,
                    'spent' => $spent,
                    'paid' => $paidInBucket,
                    'pending' => $pendingInBucket,
                    'limit' => $limit,
                    'remaining' => $remaining,
                    'percent' => min(100.0, $percent),
                    'over_limit' => bccomp($spent, $limit, 8) > 0 && bccomp($limit, '0', 8) > 0,
                    'is_blocked' => $isBlocked,
                ];
            }

            $rawItems = [];
            foreach ($currentPeriod->items as $item) {
                $scopeAmount = $this->amountForScope($item, $this->selectedQuincena);
                if (bccomp($scopeAmount, '0', 8) <= 0) {
                    continue;
                }

                if ($item->item_type === 'income') {
                    $scopeIncomePlanned = bcadd($scopeIncomePlanned, $scopeAmount, 8);
                    if ($item->status === 'paid') {
                        $scopeIncomeCollected = bcadd($scopeIncomeCollected, $scopeAmount, 8);
                    }

                    continue;
                }

                if ($item->item_type === 'expense') {
                    if ($item->status === 'paid') {
                        $scopePaidExpenses = bcadd($scopePaidExpenses, $scopeAmount, 8);
                        $scopePaidCount++;
                    } else {
                        $scopePendingExpenses = bcadd($scopePendingExpenses, $scopeAmount, 8);
                        $scopePendingCount++;
                    }

                    $itemBucket = $item->budgetBucket;
                    $priority = $itemBucket !== null ? $itemBucket->priority : ($item->debt_id !== null ? 2 : 99);
                    $rawItems[] = [
                        'id' => $item->id,
                        'title' => $item->title,
                        'amount' => $scopeAmount,
                        'status' => $item->status,
                        'bucket_name' => $itemBucket !== null ? $itemBucket->name : 'Sin bloque',
                        'bucket_key' => $itemBucket !== null ? $itemBucket->key : 'general',
                        'priority' => $priority,
                        'account_name' => $item->account?->name,
                        'debt_name' => $item->debt?->name,
                        'is_protected' => (bool) $item->minimum_payment_protected,
                        'is_recurring' => (bool) $item->is_recurring,
                    ];
                }
            }

            usort($rawItems, function (array $a, array $b): int {
                if ($a['status'] !== $b['status']) {
                    return $a['status'] === 'pending' ? -1 : 1;
                }
                if ($a['priority'] !== $b['priority']) {
                    return $a['priority'] <=> $b['priority'];
                }

                return bccomp($b['amount'], $a['amount'], 8);
            });

            $quincenaItems = collect($rawItems);
        }

        $scopeCommittedExpenses = bcadd($scopePaidExpenses, $scopePendingExpenses, 8);
        $scopeCoveragePercent = bccomp($scopeCommittedExpenses, '0', 8) > 0
            ? min(100.0, (float) bcdiv(bcmul($scopePaidExpenses, '100', 8), $scopeCommittedExpenses, 1))
            : 100.0;

        $scopeFreeCash = bcsub($totalLiquidCash, $scopePendingExpenses, 8);
        $scopeBudgetBalance = bcsub($scopeIncomePlanned, $scopeCommittedExpenses, 8);

        $firstOrderedDebt = $orderedDebts->first();
        $focusDebtId = $waterfallResult !== null && $waterfallResult->acceleratorDebtId !== null
            ? $waterfallResult->acceleratorDebtId
            : ($firstOrderedDebt !== null ? $firstOrderedDebt->id : null);

        $latestBcv = CurrencyRate::getQuote('VES', 'USD', 'bcv');
        $latestParalelo = CurrencyRate::getQuote('VES', 'USD', 'paralelo');
        $latestBinanceVes = CurrencyRate::getQuote('VES', 'USD', 'binance');
        $latestCop = CurrencyRate::getQuote('COP', 'USD', 'official') ?? CurrencyRate::getQuote('COP', 'USD', 'binance');

        $chartData = $this->buildDashboardChartData(
            currentPeriod: $currentPeriod,
            periods: $periods,
            bucketsWithProgress: $bucketsWithProgress,
        );

        return view('livewire.budget.dashboard-overview', [
            'workspaces' => $workspaces,
            'currentWorkspace' => $currentWorkspace,
            'periods' => $periods,
            'currentPeriod' => $currentPeriod,
            'periodBuckets' => $periodBuckets,
            'accounts' => $accounts,
            'accountSummaries' => $accountSummaries,
            'debts' => $orderedDebts,
            'focusDebtId' => $focusDebtId,
            'debtStrategy' => $strategy,
            'totalCurrentDebt' => $totalCurrentDebt,
            'totalInitialDebt' => $totalInitialDebt,
            'debtProgressPercent' => $debtProgressPercent,
            'totalLiquidCash' => $totalLiquidCash,
            'cashFlowSummary' => $cashFlowSummary,
            'waterfallResult' => $waterfallResult,
            'bucketsWithProgress' => $bucketsWithProgress,
            'chartData' => $chartData,
            'quincenaItems' => $quincenaItems,
            'scopeIncomePlanned' => $scopeIncomePlanned,
            'scopeIncomeCollected' => $scopeIncomeCollected,
            'scopePaidExpenses' => $scopePaidExpenses,
            'scopePendingExpenses' => $scopePendingExpenses,
            'scopeCommittedExpenses' => $scopeCommittedExpenses,
            'scopePendingCount' => $scopePendingCount,
            'scopePaidCount' => $scopePaidCount,
            'scopeCoveragePercent' => $scopeCoveragePercent,
            'scopeFreeCash' => $scopeFreeCash,
            'scopeBudgetBalance' => $scopeBudgetBalance,
            'recentTransactions' => $recentTransactions,
            'latestBcv' => $latestBcv,
            'latestParalelo' => $latestParalelo,
            'latestBinanceVes' => $latestBinanceVes,
            'latestCop' => $latestCop,
            'latestCopBinance' => CurrencyRate::getQuote('COP', 'USD', 'binance'),
        ]);
    }

    /**
     * Build structured Chart.js payloads with one-line explanations for the dashboard.
     *
     * @param  Collection<int, BudgetPeriod>  $periods
     * @param  array<int, array<string, mixed>>  $bucketsWithProgress
     * @return array{
     *     groups: array{labels: list<string>, spent: list<float>, limit: list<float>, summaryText: string},
     *     quincenaFlow: array{income: list<float>, paid: list<float>, pending: list<float>, summaryText: string},
     *     monthlyTrend: array{labels: list<string>, income: list<float>, expenses: list<float>, balance: list<float>, summaryText: string}
     * }
     */
    private function buildDashboardChartData(?BudgetPeriod $currentPeriod, Collection $periods, array $bucketsWithProgress): array
    {
        $groupLabels = [];
        $groupSpent = [];
        $groupLimit = [];
        $topGroupName = null;
        $topGroupAmount = 0.0;
        $overBudgetNames = [];

        foreach ($bucketsWithProgress as $bucket) {
            $name = (string) $bucket['name'];
            $spent = round((float) $bucket['spent'], 2);
            $limit = round((float) $bucket['limit'], 2);

            $groupLabels[] = $name;
            $groupSpent[] = $spent;
            $groupLimit[] = $limit;

            if ($spent > $topGroupAmount) {
                $topGroupAmount = $spent;
                $topGroupName = $name;
            }
            if ((bool) $bucket['over_limit']) {
                $overBudgetNames[] = $name;
            }
        }

        if (! empty($overBudgetNames)) {
            $groupsSummary = 'Excedido en: '.implode(', ', $overBudgetNames).'.';
        } elseif ($topGroupName !== null) {
            $groupsSummary = "Mayor peso del mes: {$topGroupName} ($".number_format($topGroupAmount, 2).').';
        } else {
            $groupsSummary = 'Aún sin gastos asignados a tus grupos este mes.';
        }

        $q1Income = '0.00000000';
        $q2Income = '0.00000000';
        $q1Paid = '0.00000000';
        $q2Paid = '0.00000000';
        $q1Pending = '0.00000000';
        $q2Pending = '0.00000000';

        if ($currentPeriod instanceof BudgetPeriod) {
            foreach ($currentPeriod->items as $item) {
                $q1 = $this->toNumeric($item->amount_q1);
                $q2 = $this->toNumeric($item->amount_q2);

                if ($item->item_type === 'income') {
                    $q1Income = bcadd($q1Income, $q1, 8);
                    $q2Income = bcadd($q2Income, $q2, 8);
                } elseif ($item->item_type === 'expense') {
                    if ($item->status === 'paid') {
                        $q1Paid = bcadd($q1Paid, $q1, 8);
                        $q2Paid = bcadd($q2Paid, $q2, 8);
                    } else {
                        $q1Pending = bcadd($q1Pending, $q1, 8);
                        $q2Pending = bcadd($q2Pending, $q2, 8);
                    }
                }
            }
        }

        $q1TotalOut = bcadd($q1Paid, $q1Pending, 8);
        $q2TotalOut = bcadd($q2Paid, $q2Pending, 8);
        $q1Net = (float) bcsub($q1Income, $q1TotalOut, 2);
        $q2Net = (float) bcsub($q2Income, $q2TotalOut, 2);

        $quincenaSummary = 'Saldo proyectado: Q1 $'.number_format($q1Net, 2).' · Q2 $'.number_format($q2Net, 2).'.';

        $trendIds = $periods->take(6)->pluck('id')->all();
        $trendPeriods = $trendIds !== []
            ? BudgetPeriod::query()->whereIn('id', $trendIds)->with('items')->orderBy('period_start')->get()
            : collect();

        $trendLabels = [];
        $trendIncome = [];
        $trendExpenses = [];
        $trendBalance = [];

        foreach ($trendPeriods as $p) {
            $inc = '0.00000000';
            $exp = '0.00000000';

            foreach ($p->items as $it) {
                $amt = bcadd($this->toNumeric($it->amount_q1), $this->toNumeric($it->amount_q2), 8);
                if ($it->item_type === 'income') {
                    $inc = bcadd($inc, $amt, 8);
                } elseif ($it->item_type === 'expense') {
                    $exp = bcadd($exp, $amt, 8);
                }
            }

            $bal = bcsub($inc, $exp, 8);
            $trendLabels[] = Carbon::parse($p->period_start)->translatedFormat('M Y');
            $trendIncome[] = round((float) $inc, 2);
            $trendExpenses[] = round((float) $exp, 2);
            $trendBalance[] = round((float) $bal, 2);
        }

        $trendCount = count($trendBalance);
        if ($trendCount >= 2) {
            $delta = $trendBalance[$trendCount - 1] - $trendBalance[$trendCount - 2];
            $trendSummary = $delta >= 0
                ? 'Tu margen mensual subió +$'.number_format($delta, 2).' respecto al mes previo.'
                : 'Tu margen mensual bajó -$'.number_format(abs($delta), 2).' respecto al mes previo.';
        } else {
            $lastBalance = $trendBalance[0] ?? 0.0;
            $trendSummary = 'Margen neto del período actual: $'.number_format($lastBalance, 2).'.';
        }

        return [
            'groups' => [
                'labels' => $groupLabels,
                'spent' => $groupSpent,
                'limit' => $groupLimit,
                'summaryText' => $groupsSummary,
            ],
            'quincenaFlow' => [
                'income' => [round((float) $q1Income, 2), round((float) $q2Income, 2)],
                'paid' => [round((float) $q1Paid, 2), round((float) $q2Paid, 2)],
                'pending' => [round((float) $q1Pending, 2), round((float) $q2Pending, 2)],
                'summaryText' => $quincenaSummary,
            ],
            'monthlyTrend' => [
                'labels' => $trendLabels,
                'income' => $trendIncome,
                'expenses' => $trendExpenses,
                'balance' => $trendBalance,
                'summaryText' => $trendSummary,
            ],
        ];
    }

    /**
     * @return numeric-string
     */
    private function amountForScope(BudgetItem $item, string $scope): string
    {
        return match ($scope) {
            'q1' => $this->toNumeric($item->amount_q1),
            'q2' => $this->toNumeric($item->amount_q2),
            default => bcadd($this->toNumeric($item->amount_q1), $this->toNumeric($item->amount_q2), 8),
        };
    }

    /**
     * @return numeric-string
     */
    private function toNumeric(mixed $value): string
    {
        return is_numeric($value) ? (string) $value : '0.00000000';
    }
}
