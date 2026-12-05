<?php

declare(strict_types=1);

namespace App\Livewire\Budget;

use App\Application\Budget\Actions\CalculateBudgetWaterfallAction;
use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Application\Budget\DTOs\CalculateBudgetWaterfallDTO;
use App\Domain\Budget\Enums\DebtStrategy;
use App\Domain\Budget\Services\DebtPrioritizer;
use App\Models\Account;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\CurrencyRate;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialTransaction;
use App\Models\Workspace;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Centro de Deudas | Fincab')]
class DebtManagerView extends Component
{
    public ?int $selectedWorkspaceId = null;

    public ?int $selectedPeriodId = null;

    public string $activeStrategy = 'avalanche';

    public string $simulatorExtra = '50.00';

    public bool $showArchived = false;

    public ?string $feedbackMessage = null;

    public bool $showDebtModal = false;

    public bool $showAdvancedOptions = false;

    public ?int $editingDebtId = null;

    public bool $editingDebtHasHistory = false;

    public string $debtName = '';

    public string $creditor = '';

    public string $currencyCode = 'USD';

    public string $totalAmount = '';

    public string $initialBalance = '0.00';

    public string $currentBalance = '0.00';

    public string $interestRate = '0.00';

    public string $minimumPayment = '0.00';

    public bool $showAddPrincipalModal = false;

    public ?int $principalDebtId = null;

    public string $additionalPrincipal = '';

    public ?int $principalAccountId = null;

    public string $principalNote = '';

    public bool $showPayDebtModal = false;

    public ?int $payDebtId = null;

    public string $payAmount = '';

    public ?int $payAccountId = null;

    public string $payNote = '';

    public function mount(EnsureCurrentBudgetPeriodAction $ensurePeriodAction): void
    {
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
            $this->activeStrategy = (string) $period->debt_strategy;
        }
    }

    public function switchStrategy(string $strategy, CalculateBudgetWaterfallAction $waterfallAction): void
    {
        if (! in_array($strategy, ['avalanche', 'snowball'], true)) {
            return;
        }

        $this->activeStrategy = $strategy;

        if ($this->selectedPeriodId && $this->selectedWorkspaceId) {
            /** @var BudgetPeriod|null $period */
            $period = BudgetPeriod::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->find($this->selectedPeriodId);

            if ($period !== null) {
                $period->update(['debt_strategy' => $strategy]);

                $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                    budgetPeriodId: $period->id,
                ));

                $this->feedbackMessage = $strategy === 'snowball'
                    ? 'Estrategia cambiada a Bola de Nieve (menor saldo primero).'
                    : 'Estrategia cambiada a Avalancha (mayor tasa primero).';
            }
        }
    }

    public function openDebtModal(): void
    {
        $this->resetErrorBag();
        $this->reset([
            'editingDebtId',
            'editingDebtHasHistory',
            'debtName',
            'creditor',
            'totalAmount',
            'initialBalance',
            'currentBalance',
            'interestRate',
            'minimumPayment',
            'showAdvancedOptions',
        ]);
        $this->currencyCode = 'USD';
        $this->currentBalance = '0.00';
        $this->interestRate = '0.00';
        $this->minimumPayment = '0.00';
        $this->showDebtModal = true;
    }

    public function openEditDebtModal(int $debtId): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        /** @var Debt|null $debt */
        $debt = Debt::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->find($debtId);

        if (! $debt) {
            return;
        }

        $this->resetErrorBag();
        $this->editingDebtId = $debt->id;
        $this->editingDebtHasHistory = $debt->payments()->exists() || $debt->financialTransactions()->exists();
        $this->debtName = $debt->name;
        $this->creditor = (string) ($debt->creditor ?? '');
        $this->currencyCode = $debt->currency_code ?: 'USD';
        $this->totalAmount = number_format((float) $debt->initial_balance, 2, '.', '');
        $this->currentBalance = number_format((float) $debt->current_balance, 2, '.', '');
        $this->interestRate = number_format((float) $debt->annual_interest_rate, 2, '.', '');
        $this->minimumPayment = number_format((float) $debt->minimum_payment, 2, '.', '');
        $this->showAdvancedOptions = true;
        $this->showDebtModal = true;
    }

    public function createDebt(): void
    {
        $this->saveDebt(app(CalculateBudgetWaterfallAction::class));
    }

    public function saveDebt(CalculateBudgetWaterfallAction $waterfallAction): void
    {
        if ($this->totalAmount === '' && $this->initialBalance !== '0.00') {
            $this->totalAmount = $this->initialBalance;
        }

        $rules = [
            'debtName' => 'required|string|max:255',
            'currencyCode' => 'required|in:USD,VES,COP',
            'totalAmount' => 'required|numeric|gt:0',
            'interestRate' => 'nullable|numeric|gte:0',
            'minimumPayment' => 'nullable|numeric|gte:0',
        ];

        if ($this->editingDebtId !== null) {
            $rules['currentBalance'] = 'required|numeric|gte:0';
        }

        $this->validate($rules, [
            'debtName.required' => 'El nombre del pasivo es obligatorio.',
            'totalAmount.required' => 'El monto total de la deuda es obligatorio.',
            'totalAmount.numeric' => 'El monto total debe ser un número válido.',
            'totalAmount.gt' => 'El monto total debe ser mayor a 0.',
            'currentBalance.required' => 'El saldo actual es obligatorio.',
            'currentBalance.numeric' => 'El saldo actual debe ser un número válido.',
            'currentBalance.gte' => 'El saldo actual no puede ser negativo.',
            'interestRate.numeric' => 'La tasa de interés debe ser un número.',
            'interestRate.gte' => 'La tasa de interés no puede ser negativa.',
            'minimumPayment.numeric' => 'La cuota mínima debe ser un número.',
            'minimumPayment.gte' => 'La cuota mínima no puede ser negativa.',
        ]);

        if (! $this->selectedWorkspaceId) {
            return;
        }

        $amount = bcadd($this->toNumeric($this->totalAmount), '0', 8);
        $rate = bcadd($this->toNumeric($this->interestRate), '0', 8);
        $minimum = bcadd($this->toNumeric($this->minimumPayment), '0', 8);

        if ($this->editingDebtId !== null) {
            /** @var Debt|null $debt */
            $debt = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->find($this->editingDebtId);

            if (! $debt) {
                return;
            }

            $hasHistory = $debt->payments()->exists() || $debt->financialTransactions()->exists();
            $curr = bcadd($this->toNumeric($this->currentBalance), '0', 8);

            $debt->update([
                'name' => trim($this->debtName),
                'creditor' => trim($this->creditor) ?: null,
                'currency_code' => $hasHistory ? $debt->currency_code : $this->currencyCode,
                'initial_balance' => $amount,
                'current_balance' => $curr,
                'annual_interest_rate' => $rate,
                'minimum_payment' => $minimum,
            ]);

            $this->feedbackMessage = "Pasivo \"{$debt->name}\" actualizado.";
        } else {
            /** @var Debt $debt */
            $debt = Debt::query()->create([
                'workspace_id' => $this->selectedWorkspaceId,
                'name' => trim($this->debtName),
                'creditor' => trim($this->creditor) ?: null,
                'currency_code' => $this->currencyCode ?: 'USD',
                'initial_balance' => $amount,
                'current_balance' => $amount,
                'annual_interest_rate' => $rate,
                'minimum_payment' => $minimum,
                'is_active' => true,
            ]);

            $this->feedbackMessage = "Pasivo \"{$debt->name}\" registrado.";
        }

        if ($this->selectedPeriodId) {
            $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $this->selectedPeriodId,
            ));
        }

        $this->reset([
            'editingDebtId',
            'editingDebtHasHistory',
            'debtName',
            'creditor',
            'totalAmount',
            'initialBalance',
            'currentBalance',
            'interestRate',
            'minimumPayment',
            'showDebtModal',
            'showAdvancedOptions',
        ]);
        $this->currencyCode = 'USD';
        $this->dispatch('budget-item-updated');
    }

    public function openAddPrincipalModal(int $debtId): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $exists = Debt::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->where('id', $debtId)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->resetErrorBag();
        $this->principalDebtId = $debtId;
        $this->additionalPrincipal = '';
        $this->principalAccountId = null;
        $this->principalNote = '';
        $this->showAddPrincipalModal = true;
    }

    public function addPrincipal(CalculateBudgetWaterfallAction $waterfallAction): void
    {
        $this->validate([
            'additionalPrincipal' => 'required|numeric|gt:0',
            'principalNote' => 'nullable|string|max:255',
        ], [
            'additionalPrincipal.required' => 'El monto adicional es obligatorio.',
            'additionalPrincipal.gt' => 'El monto adicional debe ser mayor a 0.',
        ]);

        if (! $this->selectedWorkspaceId || ! $this->principalDebtId) {
            return;
        }

        $debtName = '';

        DB::transaction(function () use (&$debtName): void {
            /** @var Debt|null $debt */
            $debt = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->lockForUpdate()
                ->find($this->principalDebtId);

            if (! $debt) {
                return;
            }

            $debtName = $debt->name;
            $added = bcadd($this->toNumeric($this->additionalPrincipal), '0', 8);

            $debt->update([
                'initial_balance' => bcadd($this->toNumeric($debt->initial_balance), $added, 8),
                'current_balance' => bcadd($this->toNumeric($debt->current_balance), $added, 8),
                'is_active' => true,
            ]);

            if ($this->principalAccountId !== null) {
                /** @var Account|null $account */
                $account = Account::query()
                    ->where('workspace_id', $this->selectedWorkspaceId)
                    ->lockForUpdate()
                    ->find($this->principalAccountId);

                if ($account !== null) {
                    [$exchangeRate, $amountUsd, $accountAmount] = $this->convertAmountForAccount(
                        amount: $added,
                        sourceCurrency: $debt->currency_code,
                        accountCurrency: $account->currency_code,
                    );

                    $account->update([
                        'opening_balance' => bcadd($this->toNumeric($account->opening_balance), $accountAmount, 8),
                    ]);

                    $note = trim($this->principalNote) !== ''
                        ? trim($this->principalNote)
                        : "Ampliación de deuda: {$debt->name}";

                    FinancialTransaction::query()->create([
                        'workspace_id' => $this->selectedWorkspaceId,
                        'account_id' => $account->id,
                        'debt_id' => $debt->id,
                        'transaction_type' => 'income',
                        'amount_original' => $added,
                        'currency_code' => $debt->currency_code,
                        'exchange_rate_to_usd' => $exchangeRate,
                        'amount_usd' => $amountUsd,
                        'account_amount' => $accountAmount,
                        'account_currency_code' => $account->currency_code,
                        'idempotency_key' => 'debt-principal-'.$debt->id.'-'.Str::uuid()->toString(),
                        'occurred_at' => now(),
                        'notes' => $note,
                    ]);
                }
            }
        });

        if ($this->selectedPeriodId) {
            $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $this->selectedPeriodId,
            ));
        }

        if ($debtName !== '') {
            $this->feedbackMessage = "Capital ampliado en \"{$debtName}\".";
        }

        $this->reset(['principalDebtId', 'additionalPrincipal', 'principalAccountId', 'principalNote', 'showAddPrincipalModal']);
        $this->dispatch('budget-item-updated');
        $this->dispatch('account-updated');
    }

    public function openPayDebtModal(int $debtId): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        /** @var Debt|null $debt */
        $debt = Debt::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->find($debtId);

        if (! $debt) {
            return;
        }

        $this->resetErrorBag();
        $this->payDebtId = $debt->id;

        $balance = $this->toNumeric($debt->current_balance);
        $minPay = $this->toNumeric($debt->minimum_payment);
        $suggested = (bccomp($minPay, '0', 8) > 0 && bccomp($minPay, $balance, 8) < 0)
            ? $minPay
            : $balance;

        $this->payAmount = bccomp($suggested, '0', 8) > 0
            ? number_format((float) $suggested, 2, '.', '')
            : '';
        $this->payAccountId = null;
        $this->payNote = '';
        $this->showPayDebtModal = true;
    }

    public function recordDirectPayment(CalculateBudgetWaterfallAction $waterfallAction): void
    {
        $this->validate([
            'payAmount' => 'required|numeric|gt:0',
            'payNote' => 'nullable|string|max:255',
        ], [
            'payAmount.required' => 'El monto del abono es obligatorio.',
            'payAmount.gt' => 'El monto del abono debe ser mayor a 0.',
        ]);

        if (! $this->selectedWorkspaceId || ! $this->payDebtId) {
            return;
        }

        $debtName = '';

        DB::transaction(function () use (&$debtName): void {
            /** @var Debt|null $debt */
            $debt = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->lockForUpdate()
                ->find($this->payDebtId);

            if (! $debt) {
                return;
            }

            $debtName = $debt->name;
            $requested = bcadd($this->toNumeric($this->payAmount), '0', 8);
            $currentBal = $this->toNumeric($debt->current_balance);

            $appliedPayment = bccomp($requested, $currentBal, 8) > 0 && bccomp($currentBal, '0', 8) > 0
                ? $currentBal
                : $requested;

            $newBalance = bcsub($currentBal, $appliedPayment, 8);
            if (bccomp($newBalance, '0', 8) < 0) {
                $newBalance = '0.00000000';
            }

            $debt->update([
                'current_balance' => $newBalance,
            ]);

            /** @var Account|null $account */
            $account = null;
            if ($this->payAccountId !== null) {
                $account = Account::query()
                    ->where('workspace_id', $this->selectedWorkspaceId)
                    ->lockForUpdate()
                    ->find($this->payAccountId);
            }

            if ($account === null) {
                $account = Account::query()
                    ->where('workspace_id', $this->selectedWorkspaceId)
                    ->where('currency_code', $debt->currency_code)
                    ->where('is_active', true)
                    ->first()
                    ?? Account::query()
                        ->where('workspace_id', $this->selectedWorkspaceId)
                        ->where('is_active', true)
                        ->first()
                    ?? Account::query()->create([
                        'workspace_id' => $this->selectedWorkspaceId,
                        'name' => 'Cuenta General',
                        'currency_code' => $debt->currency_code,
                        'opening_balance' => '0.00000000',
                        'is_active' => true,
                    ]);
            }

            [$exchangeRate, $amountUsd, $accountDeduction] = $this->convertAmountForAccount(
                amount: $appliedPayment,
                sourceCurrency: $debt->currency_code,
                accountCurrency: $account->currency_code,
            );

            $account->update([
                'opening_balance' => bcsub($this->toNumeric($account->opening_balance), $accountDeduction, 8),
            ]);

            $note = trim($this->payNote) !== ''
                ? trim($this->payNote)
                : "Abono directo a {$debt->name}";

            /** @var FinancialTransaction $transaction */
            $transaction = FinancialTransaction::query()->create([
                'workspace_id' => $this->selectedWorkspaceId,
                'account_id' => $account->id,
                'debt_id' => $debt->id,
                'transaction_type' => 'debt_payment',
                'amount_original' => $appliedPayment,
                'currency_code' => $debt->currency_code,
                'exchange_rate_to_usd' => $exchangeRate,
                'amount_usd' => $amountUsd,
                'account_amount' => $accountDeduction,
                'account_currency_code' => $account->currency_code,
                'idempotency_key' => 'debt-direct-payment-'.$debt->id.'-'.Str::uuid()->toString(),
                'occurred_at' => now(),
                'notes' => $note,
            ]);

            DebtPayment::query()->create([
                'debt_id' => $debt->id,
                'financial_transaction_id' => $transaction->id,
                'currency_code' => $debt->currency_code,
                'principal_amount' => $appliedPayment,
                'interest_amount' => '0.00000000',
                'fees_amount' => '0.00000000',
                'principal_amount_usd' => $amountUsd,
                'interest_amount_usd' => '0.00000000',
                'fees_amount_usd' => '0.00000000',
            ]);
        });

        if ($this->selectedPeriodId) {
            $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $this->selectedPeriodId,
            ));
        }

        if ($debtName !== '') {
            $this->feedbackMessage = "Abono registrado en \"{$debtName}\".";
        }

        $this->reset(['payDebtId', 'payAmount', 'payAccountId', 'payNote', 'showPayDebtModal']);
        $this->dispatch('budget-item-updated');
        $this->dispatch('account-updated');
    }

    public function deleteDebt(int $debtId, CalculateBudgetWaterfallAction $waterfallAction): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $message = null;

        DB::transaction(function () use ($debtId, &$message): void {
            /** @var Debt|null $debt */
            $debt = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->find($debtId);

            if (! $debt) {
                return;
            }

            $hasHistory = $debt->payments()->exists()
                || $debt->financialTransactions()->exists()
                || $debt->budgetItems()->exists();

            if (! $hasHistory) {
                $name = $debt->name;
                $debt->delete();
                $message = "Pasivo \"{$name}\" eliminado.";

                return;
            }

            // Archive safely: clear pending auto-generated minimum items and unlink other pending items
            BudgetItem::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('debt_id', $debt->id)
                ->where('status', 'pending')
                ->where('minimum_payment_protected', true)
                ->doesntHave('financialTransactions')
                ->delete();

            BudgetItem::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('debt_id', $debt->id)
                ->where('status', 'pending')
                ->update([
                    'debt_id' => null,
                    'minimum_payment_protected' => false,
                ]);

            $debt->update(['is_active' => false]);
            $message = "Pasivo \"{$debt->name}\" archivado (se conserva su historial de pagos).";
        });

        if ($this->selectedPeriodId) {
            $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $this->selectedPeriodId,
            ));
        }

        $this->feedbackMessage = $message;
        $this->dispatch('budget-item-updated');
    }

    public function restoreDebt(int $debtId, CalculateBudgetWaterfallAction $waterfallAction): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        /** @var Debt|null $debt */
        $debt = Debt::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->find($debtId);

        if (! $debt) {
            return;
        }

        $debt->update(['is_active' => true]);

        if ($this->selectedPeriodId) {
            $waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                budgetPeriodId: $this->selectedPeriodId,
            ));
        }

        $this->feedbackMessage = "Pasivo \"{$debt->name}\" reactivado.";
        $this->dispatch('budget-item-updated');
    }

    #[On('budget-item-updated')]
    #[On('account-updated')]
    public function refreshData(): void
    {
        // Re-renders with fresh balances
    }

    public function render(DebtPrioritizer $prioritizer): View
    {
        $debts = collect();
        $archivedDebts = collect();
        $accounts = collect();
        $recentPayments = collect();

        if (is_int($this->selectedWorkspaceId)) {
            $debts = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('is_active', true)
                ->get();

            $archivedDebts = Debt::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('is_active', false)
                ->orderBy('name')
                ->get();

            $accounts = Account::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('is_active', true)
                ->orderBy('currency_code')
                ->orderBy('name')
                ->get();

            $recentPayments = DebtPayment::query()
                ->whereHas('debt', fn ($q) => $q->where('workspace_id', $this->selectedWorkspaceId))
                ->with('debt')
                ->latest()
                ->take(10)
                ->get();
        }

        $debtsArray = [];
        foreach ($debts as $d) {
            $debtsArray[] = [
                'id' => (int) $d->id,
                'current_balance' => $this->toNumeric($d->current_balance),
                'annual_interest_rate' => $this->toNumeric($d->annual_interest_rate),
            ];
        }

        $strategyEnum = DebtStrategy::tryFrom($this->activeStrategy) ?? DebtStrategy::Avalanche;
        $prioritized = $prioritizer->prioritize($debtsArray, $strategyEnum);

        $prioritizedIds = array_column($prioritized, 'id');
        $sortedDebts = $debts->sortBy(fn (Debt $d) => array_search($d->id, $prioritizedIds, true))->values();

        $extraAmount = max(0.0, is_numeric($this->simulatorExtra) ? (float) $this->simulatorExtra : 0.0);
        $simulationResults = [];
        if ($sortedDebts->isNotEmpty()) {
            /** @var Debt $topDebt */
            $topDebt = $sortedDebts->first();
            $balance = (float) $topDebt->current_balance;
            $minPay = (float) $topDebt->minimum_payment;
            $annualRate = (float) $topDebt->annual_interest_rate;

            $isImmediatePayoff = $extraAmount >= $balance && $balance > 0;
            $surplus = max(0.0, $extraAmount - $balance);

            $standardSim = $this->simulatePayoffMonths($balance, $minPay, $annualRate);
            $acceleratedSim = $this->simulatePayoffMonths($balance, $minPay + $extraAmount, $annualRate);

            $monthsStandard = $standardSim['months'];
            $monthsAccelerated = $acceleratedSim['months'];
            $monthsSaved = (! $standardSim['stalled'] && ! $acceleratedSim['stalled'])
                ? max(0, $monthsStandard - $monthsAccelerated)
                : 0;

            $simulationResults = [
                'targetDebtName' => $topDebt->name,
                'currencyCode' => $topDebt->currency_code ?: 'USD',
                'balance' => $balance,
                'minPay' => $minPay,
                'annualRate' => $annualRate,
                'isImmediatePayoff' => $isImmediatePayoff,
                'surplus' => $surplus,
                'monthsStandard' => $monthsStandard,
                'monthsAccelerated' => $monthsAccelerated,
                'monthsSaved' => $monthsSaved,
                'standardStalled' => $standardSim['stalled'],
                'acceleratedStalled' => $acceleratedSim['stalled'],
            ];
        }

        $principalDebt = $this->principalDebtId ? $debts->firstWhere('id', $this->principalDebtId) : null;
        $payDebt = $this->payDebtId ? $debts->firstWhere('id', $this->payDebtId) : null;

        return view('livewire.budget.debt-manager-view', [
            'sortedDebts' => $sortedDebts,
            'archivedDebts' => $archivedDebts,
            'accounts' => $accounts,
            'recentPayments' => $recentPayments,
            'simulationResults' => $simulationResults,
            'principalDebt' => $principalDebt,
            'payDebt' => $payDebt,
        ]);
    }

    public static function formatCurrency(float $amount, string $currencyCode): string
    {
        return match (strtoupper($currencyCode)) {
            'VES' => 'Bs '.number_format($amount, 2),
            'COP' => 'COP '.number_format($amount, 0),
            default => '$'.number_format($amount, 2),
        };
    }

    /**
     * @return array{months: int, stalled: bool}
     */
    private function simulatePayoffMonths(float $balance, float $monthlyPayment, float $annualRate): array
    {
        if ($balance <= 0.0 || $monthlyPayment <= 0.0) {
            return ['months' => 0, 'stalled' => false];
        }

        if ($annualRate <= 0.0) {
            return ['months' => (int) ceil($balance / $monthlyPayment), 'stalled' => false];
        }

        $monthlyRate = ($annualRate / 100.0) / 12.0;
        if ($monthlyPayment <= ($balance * $monthlyRate)) {
            return ['months' => 0, 'stalled' => true];
        }

        $remaining = $balance;
        $months = 0;
        while ($remaining > 0.005 && $months < 600) {
            $remaining = ($remaining * (1.0 + $monthlyRate)) - $monthlyPayment;
            $months++;
        }

        return ['months' => $months, 'stalled' => $remaining > 0.005];
    }

    /**
     * @param  numeric-string  $amount
     * @return array{0: numeric-string, 1: numeric-string, 2: numeric-string}
     */
    private function convertAmountForAccount(string $amount, string $sourceCurrency, string $accountCurrency): array
    {
        $exchangeRate = '1.000000000000';
        if ($sourceCurrency !== 'USD') {
            $rate = CurrencyRate::getMultiplier($sourceCurrency, 'USD');
            if ($rate !== null && is_numeric($rate) && (float) $rate > 0) {
                $exchangeRate = (string) $rate;
            }
        }

        $amountUsd = bcmul($amount, $exchangeRate, 8);
        $accountAmount = $amount;

        if ($accountCurrency !== $sourceCurrency) {
            if ($accountCurrency === 'USD') {
                $accountAmount = $amountUsd;
            } else {
                $accMult = CurrencyRate::getMultiplier($accountCurrency, 'USD');
                if ($accMult !== null && is_numeric($accMult) && (float) $accMult > 0) {
                    $accountAmount = bcdiv($amountUsd, (string) $accMult, 8);
                }
            }
        }

        return [$exchangeRate, $amountUsd, $accountAmount];
    }

    /**
     * @return numeric-string
     */
    private function toNumeric(mixed $value): string
    {
        return is_numeric($value) ? (string) $value : '0.00000000';
    }
}
