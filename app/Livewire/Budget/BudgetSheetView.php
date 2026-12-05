<?php

declare(strict_types=1);

namespace App\Livewire\Budget;

use App\Application\Budget\Actions\CreateBudgetItemAction;
use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Application\Budget\Actions\GetLiquidityMetricsAction;
use App\Application\Budget\Actions\UpdateBudgetItemAction;
use App\Application\Budget\DTOs\CreateBudgetItemDTO;
use App\Application\Budget\DTOs\UpdateBudgetItemDTO;
use App\Domain\Budget\Enums\SplitMode;
use App\Domain\Budget\Exceptions\DiscretionaryExpenseBlockedException;
use App\Domain\Budget\Exceptions\ProtectedDebtMinimumException;
use App\Domain\Budget\Services\QuincenaCalculator;
use App\Livewire\Concerns\ManagesBudgetBuckets;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\CurrencyRate;
use App\Models\Debt;
use App\Models\Workspace;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Hoja Presupuestaria | Fincab')]
class BudgetSheetView extends Component
{
    use ManagesBudgetBuckets;

    public ?int $selectedWorkspaceId = null;

    public ?int $selectedPeriodId = null;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $quincenaFilter = 'all';

    public string $bucketFilter = 'all';

    public string $typeFilter = 'all';

    public string $recurringFilter = 'all';

    public bool $showItemModal = false;

    public bool $showCurrencyConverter = false;

    public bool $showAdvancedOptions = false;

    public ?int $editingItemId = null;

    public string $title = '';

    public ?int $bucketId = null;

    public ?string $incomeCategory = null;

    public ?int $debtId = null;

    public ?int $accountId = null;

    public string $itemType = 'expense';

    public string $splitMode = 'equal';

    public string $totalAmount = '';

    public string $currency = 'USD';

    public string $rateSource = 'bcv';

    public string $localAmount = '';

    public string $manualQuote = '';

    public string $amountQ1 = '0.00';

    public string $amountQ2 = '0.00';

    public bool $isRecurring = false;

    public string $justification = '';

    public string $feedbackMessage = '';

    public function mount(EnsureCurrentBudgetPeriodAction $ensurePeriodAction, ?int $workspaceId = null, ?int $periodId = null): void
    {
        $user = Auth::user();
        if ($user) {
            $workspace = $workspaceId
                ? $user->workspaces()->find($workspaceId)
                : $user->workspaces()->first();

            if (! $workspace) {
                $workspace = Workspace::query()->create([
                    'owner_id' => $user->id,
                    'name' => 'Finanzas Personales',
                    'type' => 'personal',
                    'base_currency' => 'USD',
                ]);
            }

            $this->selectedWorkspaceId = $workspace->id;

            $currentPeriod = $ensurePeriodAction->execute($workspace->id);

            $period = $periodId
                ? (BudgetPeriod::query()->where('workspace_id', $workspace->id)->find($periodId) ?? $currentPeriod)
                : $currentPeriod;

            $this->selectedPeriodId = $period->id;
        }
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
            $this->feedbackMessage = '';
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->quincenaFilter = 'all';
        $this->bucketFilter = 'all';
        $this->typeFilter = 'all';
        $this->recurringFilter = 'all';
    }

    public function toggleStatus(int $itemId, UpdateBudgetItemAction $updateAction): void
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

        $newStatus = $item->status === 'paid' ? 'pending' : 'paid';

        $updateAction->execute(new UpdateBudgetItemDTO(
            budgetItemId: $item->id,
            status: $newStatus,
        ));

        $this->feedbackMessage = $newStatus === 'paid'
            ? "Partida \"{$item->title}\" marcada como pagada."
            : "Partida \"{$item->title}\" devuelta a pendiente.";

        $this->dispatch('budget-item-updated');
        $this->dispatch('account-updated');
    }

    public function openCreateModal(): void
    {
        $this->resetErrorBag();
        $this->reset([
            'editingItemId',
            'title',
            'bucketId',
            'incomeCategory',
            'debtId',
            'accountId',
            'isRecurring',
            'justification',
            'localAmount',
            'manualQuote',
            'showCurrencyConverter',
            'showAdvancedOptions',
        ]);
        $this->isRecurring = false;
        $this->currency = 'USD';
        $this->rateSource = 'bcv';
        $this->itemType = 'expense';
        $this->incomeCategory = null;
        $this->splitMode = 'equal';
        $this->totalAmount = '';
        $this->amountQ1 = '0.00';
        $this->amountQ2 = '0.00';
        $this->showItemModal = true;
    }

    public function updatedItemType(string $val): void
    {
        if ($val === 'income') {
            if (empty($this->incomeCategory)) {
                $this->incomeCategory = BudgetItem::INCOME_CATEGORY_SALARY;
            }
            $this->debtId = null;
            $this->bucketId = null;
        } else {
            $this->incomeCategory = null;
        }
    }

    public function updatedCurrency(string $val): void
    {
        if ($val === 'VES' && ! in_array($this->rateSource, ['bcv', 'paralelo', 'binance', 'manual'], true)) {
            $this->rateSource = 'bcv';
        } elseif ($val === 'COP' && ! in_array($this->rateSource, ['official', 'binance', 'manual'], true)) {
            $this->rateSource = 'official';
        }

        $this->recalculateFromLocalAmount();
    }

    public function updatedLocalAmount(string $val): void
    {
        $this->recalculateFromLocalAmount();
    }

    public function selectRateSource(string $source): void
    {
        $this->rateSource = $source;
        $this->syncAmountsAfterRateChange();
    }

    public function updatedRateSource(string $val): void
    {
        $this->syncAmountsAfterRateChange();
    }

    public function updatedManualQuote(string $val): void
    {
        $this->syncAmountsAfterRateChange();
    }

    public function updatedAccountId(?int $val): void
    {
        if (! $val || ! $this->selectedWorkspaceId) {
            $this->currency = 'USD';
            $this->localAmount = '';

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
            $this->currency = $account->currency_code;
            $this->showCurrencyConverter = true;

            if ($this->currency === 'VES' && ! in_array($this->rateSource, ['bcv', 'paralelo', 'binance', 'manual'], true)) {
                $this->rateSource = 'bcv';
            } elseif ($this->currency === 'COP' && ! in_array($this->rateSource, ['official', 'binance', 'manual'], true)) {
                $this->rateSource = 'official';
            }

            if (! empty($this->totalAmount) && is_numeric($this->totalAmount) && (float) $this->totalAmount > 0) {
                $rate = $this->getActiveExchangeRate();
                if ($rate && (float) $rate > 0) {
                    $this->localAmount = bcmul($this->toNumeric($this->totalAmount), $this->toNumeric($rate), 2);
                }
            }
        } else {
            $this->currency = 'USD';
            $this->localAmount = '';
        }
    }

    private function syncAmountsAfterRateChange(): void
    {
        $rate = $this->getActiveExchangeRate();
        if (! $rate || (float) $rate <= 0) {
            return;
        }

        if (! empty($this->localAmount) && is_numeric($this->localAmount) && (float) $this->localAmount > 0) {
            $usdTotal = bcdiv($this->toNumeric($this->localAmount), $this->toNumeric($rate), 2);
            $this->totalAmount = $usdTotal;
            if ($this->splitMode === 'equal') {
                $this->recalculateEqualSplit();
            }
        } elseif (! empty($this->totalAmount) && is_numeric($this->totalAmount) && (float) $this->totalAmount > 0) {
            $this->localAmount = bcmul($this->toNumeric($this->totalAmount), $this->toNumeric($rate), 2);
        }
    }

    public function getActiveExchangeRate(): ?string
    {
        if ($this->currency === 'USD') {
            return '1.00';
        }

        if ($this->rateSource === 'manual') {
            return is_numeric($this->manualQuote) && (float) $this->manualQuote > 0 ? (string) $this->manualQuote : null;
        }

        $quote = CurrencyRate::getQuote($this->currency, 'USD', $this->rateSource);
        if ($quote === null && $this->currency === 'COP') {
            $quote = CurrencyRate::getQuote('COP', 'USD', 'official') ?? CurrencyRate::getQuote('COP', 'USD', 'binance');
        }

        return $quote;
    }

    public function recalculateFromLocalAmount(): void
    {
        if ($this->currency === 'USD') {
            return;
        }

        if (empty($this->localAmount) || ! is_numeric($this->localAmount) || (float) $this->localAmount <= 0) {
            return;
        }

        $rate = $this->getActiveExchangeRate();
        if ($rate && (float) $rate > 0) {
            $usdTotal = bcdiv($this->toNumeric($this->localAmount), $this->toNumeric($rate), 2);
            $this->totalAmount = $usdTotal;
            $this->recalculateEqualSplit();
        }
    }

    public function openEditModal(int $itemId): void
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

        $this->resetErrorBag();
        $this->editingItemId = $item->id;
        $this->title = $item->title;
        $this->bucketId = $item->budget_bucket_id;
        $this->debtId = $item->debt_id;
        $this->accountId = $item->account_id;
        $this->itemType = $item->item_type;
        $this->splitMode = $item->split_mode ?? 'equal';
        $this->amountQ1 = number_format((float) $item->amount_q1, 2, '.', '');
        $this->amountQ2 = number_format((float) $item->amount_q2, 2, '.', '');
        $this->totalAmount = bcadd($this->toNumeric($item->amount_q1), $this->toNumeric($item->amount_q2), 2);
        $this->isRecurring = (bool) $item->is_recurring;
        $this->incomeCategory = $item->income_category;
        $this->justification = '';
        $this->currency = 'USD';
        $this->rateSource = 'bcv';
        $this->localAmount = '';
        $this->manualQuote = '';
        $this->showCurrencyConverter = false;
        $this->showAdvancedOptions = $item->debt_id !== null;

        if ($item->account_id) {
            /** @var Account|null $account */
            $account = Account::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->find($item->account_id);
            if ($account && $account->currency_code !== 'USD') {
                $this->currency = $account->currency_code;
                $this->rateSource = $this->currency === 'COP' ? 'official' : 'bcv';
                $this->showCurrencyConverter = true;
                $rate = $this->getActiveExchangeRate();
                if ($rate && (float) $rate > 0) {
                    $this->localAmount = bcmul($this->toNumeric($this->totalAmount), $this->toNumeric($rate), 2);
                }
            }
        }

        $this->showItemModal = true;
    }

    public function updatedTotalAmount(string $value): void
    {
        if ($this->showCurrencyConverter && $this->currency !== 'USD' && is_numeric($value) && (float) $value > 0) {
            $rate = $this->getActiveExchangeRate();
            if ($rate && (float) $rate > 0) {
                $this->localAmount = bcmul($this->toNumeric($value), $this->toNumeric($rate), 2);
            }
        }

        if ($this->splitMode === 'equal') {
            $this->recalculateEqualSplit();
        }
    }

    public function updatedAmountQ1(string $value): void
    {
        if ($this->splitMode === 'manual') {
            $this->recalculateTotalFromQuincenas();
        }
    }

    public function updatedAmountQ2(string $value): void
    {
        if ($this->splitMode === 'manual') {
            $this->recalculateTotalFromQuincenas();
        }
    }

    public function setDistribution(string $type): void
    {
        $total = $this->toNumeric($this->totalAmount);

        if ($type === 'equal') {
            $this->splitMode = 'equal';
            $calc = new QuincenaCalculator;
            $split = $calc->calculateSplit($total, SplitMode::Equal);
            $this->amountQ1 = number_format((float) $split['q1'], 2, '.', '');
            $this->amountQ2 = number_format((float) $split['q2'], 2, '.', '');
        } elseif ($type === 'q1_only') {
            $this->splitMode = 'manual';
            $this->amountQ1 = number_format((float) $total, 2, '.', '');
            $this->amountQ2 = '0.00';
        } elseif ($type === 'q2_only') {
            $this->splitMode = 'manual';
            $this->amountQ1 = '0.00';
            $this->amountQ2 = number_format((float) $total, 2, '.', '');
        } elseif ($type === 'manual') {
            $this->splitMode = 'manual';
        }
    }

    private function recalculateEqualSplit(): void
    {
        $total = $this->toNumeric($this->totalAmount);
        $calc = new QuincenaCalculator;
        $split = $calc->calculateSplit($total, SplitMode::Equal);
        $this->amountQ1 = number_format((float) $split['q1'], 2, '.', '');
        $this->amountQ2 = number_format((float) $split['q2'], 2, '.', '');
    }

    private function recalculateTotalFromQuincenas(): void
    {
        $total = bcadd($this->toNumeric($this->amountQ1), $this->toNumeric($this->amountQ2), 2);
        $this->totalAmount = number_format((float) $total, 2, '.', '');

        if ($this->showCurrencyConverter && $this->currency !== 'USD' && (float) $total > 0) {
            $rate = $this->getActiveExchangeRate();
            if ($rate && (float) $rate > 0) {
                $this->localAmount = bcmul($this->toNumeric($this->totalAmount), $this->toNumeric($rate), 2);
            }
        }
    }

    public function saveItem(
        CreateBudgetItemAction $createAction,
        UpdateBudgetItemAction $updateAction,
    ): void {
        if ($this->splitMode === 'equal' && ! empty($this->totalAmount)) {
            $this->recalculateEqualSplit();
        }
        $this->validate([
            'title' => 'required|string|max:255',
            'amountQ1' => 'required|numeric|gte:0',
            'amountQ2' => 'required|numeric|gte:0',
        ], [
            'title.required' => 'El título de la partida es obligatorio.',
            'amountQ1.required' => 'El monto para Q1 es obligatorio.',
            'amountQ2.required' => 'El monto para Q2 es obligatorio.',
        ]);

        if (! $this->selectedWorkspaceId || ! $this->selectedPeriodId) {
            return;
        }

        if ($this->itemType === 'income') {
            $this->debtId = null;
            $this->bucketId = null;
            if (empty($this->incomeCategory)) {
                $this->incomeCategory = BudgetItem::INCOME_CATEGORY_SALARY;
            }
        } else {
            $this->incomeCategory = null;
        }

        try {
            if ($this->editingItemId !== null) {
                $dto = new UpdateBudgetItemDTO(
                    budgetItemId: $this->editingItemId,
                    title: $this->title,
                    splitMode: $this->splitMode,
                    amountQ1: $this->toNumeric($this->amountQ1),
                    amountQ2: $this->toNumeric($this->amountQ2),
                    isRecurring: $this->isRecurring,
                    accountId: $this->accountId,
                    updateAccountId: true,
                    incomeCategory: $this->incomeCategory,
                    updateIncomeCategory: true,
                    budgetBucketId: $this->bucketId,
                    updateBudgetBucketId: true,
                    debtId: $this->debtId,
                    updateDebtId: true,
                    itemType: $this->itemType,
                );

                $updateAction->execute($dto);
            } else {
                $note = null;
                if ($this->currency !== 'USD' && ! empty($this->localAmount)) {
                    $activeRate = $this->getActiveExchangeRate() ?? 'N/A';
                    $rateLabel = strtoupper($this->rateSource);
                    $note = "[{$this->localAmount} {$this->currency} @ {$activeRate} {$rateLabel}]";
                }
                $finalJustification = trim(($this->justification ? $this->justification.' ' : '').($note ?? ''));

                $dto = new CreateBudgetItemDTO(
                    workspaceId: $this->selectedWorkspaceId,
                    budgetPeriodId: $this->selectedPeriodId,
                    budgetBucketId: $this->bucketId,
                    title: $this->title,
                    itemType: $this->itemType,
                    incomeCategory: $this->incomeCategory,
                    splitMode: $this->splitMode,
                    amountQ1: $this->toNumeric($this->amountQ1),
                    amountQ2: $this->toNumeric($this->amountQ2),
                    status: 'pending',
                    debtId: $this->debtId,
                    accountId: $this->accountId,
                    isRecurring: $this->isRecurring,
                    referenceDate: now()->toDateTimeImmutable(),
                    justification: $finalJustification ?: null,
                );

                $createAction->execute($dto);
            }

            $this->dispatch('budget-item-updated');
            $this->dispatch('account-updated');
            $this->showItemModal = false;
            $this->feedbackMessage = 'Partida guardada correctamente.';
        } catch (ProtectedDebtMinimumException $e) {
            throw ValidationException::withMessages([
                'amountQ1' => $e->getMessage(),
            ]);
        } catch (DiscretionaryExpenseBlockedException $e) {
            throw ValidationException::withMessages([
                'justification' => $e->getMessage().' Se requiere una justificación válida para continuar.',
            ]);
        }
    }

    public function deleteItem(int $itemId): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $deletedTitle = null;
        $wasReversed = false;

        DB::transaction(function () use ($itemId, &$deletedTitle, &$wasReversed): void {
            /** @var BudgetItem|null $item */
            $item = BudgetItem::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->find($itemId);

            if (! $item) {
                return;
            }

            $deletedTitle = $item->title;

            if ($item->status === 'paid') {
                $wasReversed = true;
                // Trigger BudgetItemObserver reversal (restores account and debt balances & deletes linked transactions)
                $item->update(['status' => 'pending']);
            }

            // Safety cleanup for any stray financial transactions before deleting item
            foreach ($item->financialTransactions()->get() as $tx) {
                $tx->debtPayment()->delete();
                $tx->delete();
            }

            $item->delete();
        });

        if ($deletedTitle !== null) {
            $this->feedbackMessage = $wasReversed
                ? "Partida \"{$deletedTitle}\" eliminada y saldo revertido."
                : "Partida \"{$deletedTitle}\" eliminada.";
        }

        $this->dispatch('budget-item-updated');
        $this->dispatch('account-updated');
    }

    public function render(GetLiquidityMetricsAction $liquidityAction): View
    {
        $periods = $this->selectedWorkspaceId
            ? BudgetPeriod::query()->where('workspace_id', $this->selectedWorkspaceId)->orderByDesc('period_start')->get()
            : collect();

        $liquidityMetrics = $this->selectedWorkspaceId
            ? $liquidityAction->execute($this->selectedWorkspaceId, $this->selectedPeriodId)
            : null;

        $buckets = $this->selectedPeriodId
            ? BudgetBucket::query()->where('budget_period_id', $this->selectedPeriodId)->orderBy('priority')->get()
            : collect();

        $debts = $this->selectedWorkspaceId
            ? Debt::query()->where('workspace_id', $this->selectedWorkspaceId)->where('is_active', true)->get()
            : collect();

        $accounts = $this->selectedWorkspaceId
            ? Account::query()->where('workspace_id', $this->selectedWorkspaceId)->where('is_active', true)->get()
            : collect();

        $query = BudgetItem::query()
            ->with(['budgetBucket', 'debt', 'account'])
            ->where('budget_period_id', $this->selectedPeriodId);

        if ($this->typeFilter === 'expense') {
            $query->where('item_type', 'expense');
        } elseif ($this->typeFilter === 'income') {
            $query->where('item_type', 'income');
        }

        if (in_array($this->statusFilter, ['pending', 'paid'], true)) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->bucketFilter !== 'all') {
            $query->whereHas('budgetBucket', fn ($q) => $q->where('key', $this->bucketFilter));
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where('title', 'like', $term);
        }

        $items = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();

        if ($this->quincenaFilter === 'q1') {
            $items = $items->filter(fn (BudgetItem $item): bool => bccomp($this->toNumeric($item->amount_q1), '0', 8) > 0);
        } elseif ($this->quincenaFilter === 'q2') {
            $items = $items->filter(fn (BudgetItem $item): bool => bccomp($this->toNumeric($item->amount_q2), '0', 8) > 0);
        }

        if ($this->recurringFilter === 'recurring') {
            $items = $items->filter(fn (BudgetItem $item): bool => (bool) $item->is_recurring);
        }

        $summaryIncome = '0.00000000';
        $summaryExpense = '0.00000000';
        $summaryPending = '0.00000000';
        $summaryPaid = '0.00000000';

        foreach ($items as $item) {
            $val = match ($this->quincenaFilter) {
                'q1' => $this->toNumeric($item->amount_q1),
                'q2' => $this->toNumeric($item->amount_q2),
                default => bcadd($this->toNumeric($item->amount_q1), $this->toNumeric($item->amount_q2), 8),
            };

            if ($item->item_type === 'income') {
                $summaryIncome = bcadd($summaryIncome, $val, 8);
            } else {
                $summaryExpense = bcadd($summaryExpense, $val, 8);
                if ($item->status === 'paid') {
                    $summaryPaid = bcadd($summaryPaid, $val, 8);
                } else {
                    $summaryPending = bcadd($summaryPending, $val, 8);
                }
            }
        }

        $totalLiquidCash = '0.00000000';
        foreach ($accounts as $acc) {
            $totalLiquidCash = bcadd($totalLiquidCash, $this->toNumeric($acc->getBalanceInUsd()), 8);
        }

        return view('livewire.budget.budget-sheet-view', [
            'periods' => $periods,
            'items' => $items,
            'buckets' => $buckets,
            'debts' => $debts,
            'accounts' => $accounts,
            'liquidityMetrics' => $liquidityMetrics,
            'totalLiquidCash' => $totalLiquidCash,
            'typeFilter' => $this->typeFilter,
            'summaryIncome' => $summaryIncome,
            'summaryExpense' => $summaryExpense,
            'summaryPending' => $summaryPending,
            'summaryPaid' => $summaryPaid,
            'bcvQuote' => CurrencyRate::getQuote('VES', 'USD', 'bcv'),
            'paraleloQuote' => CurrencyRate::getQuote('VES', 'USD', 'paralelo'),
            'binanceVesQuote' => CurrencyRate::getQuote('VES', 'USD', 'binance'),
            'copQuote' => CurrencyRate::getQuote('COP', 'USD', 'official') ?? CurrencyRate::getQuote('COP', 'USD', 'binance'),
            'copBinanceQuote' => CurrencyRate::getQuote('COP', 'USD', 'binance'),
        ]);
    }

    /**
     * @return numeric-string
     */
    private function toNumeric(mixed $value): string
    {
        return is_numeric($value) ? (string) $value : '0.00000000';
    }
}
