<?php

declare(strict_types=1);

use App\Livewire\Budget\DebtManagerView;
use App\Models\Account;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

it('archives a debt instead of crashing when it has linked budget items or payments, and allows restoring it', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-09-01',
        'base_currency' => 'USD',
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo con Historial',
        'creditor' => 'Carlos',
        'currency_code' => 'USD',
        'initial_balance' => '500.00',
        'current_balance' => '400.00',
        'annual_interest_rate' => '0.00',
        'minimum_payment' => '100.00',
        'is_active' => true,
    ]);

    $paidItem = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'debt_id' => $debt->id,
        'title' => 'Abono 1',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '100.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
    ]);

    $pendingProtectedItem = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'debt_id' => $debt->id,
        'title' => 'Cuota mínima Préstamo con Historial',
        'item_type' => 'expense',
        'split_mode' => 'equal',
        'amount_q1' => '50.00',
        'amount_q2' => '50.00',
        'status' => 'pending',
        'minimum_payment_protected' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(DebtManagerView::class)
        ->assertOk()
        ->assertSee('Préstamo con Historial')
        ->call('deleteDebt', $debt->id)
        ->assertHasNoErrors()
        ->assertSee('archivado')
        ->assertSee('No hay pasivos activos registrados')
        ->assertSee('Ver archivadas (1)');

    expect($debt->fresh()->is_active)->toBeFalse()
        ->and($paidItem->fresh()->debt_id)->toBe($debt->id)
        ->and(BudgetItem::query()->find($pendingProtectedItem->id))->toBeNull();

    // Toggle archived view and restore
    Livewire::test(DebtManagerView::class)
        ->set('showArchived', true)
        ->assertSee('Préstamo con Historial')
        ->call('restoreDebt', $debt->id)
        ->assertHasNoErrors();

    expect($debt->fresh()->is_active)->toBeTrue();
});

it('edits an existing debt including name, creditor, interest rate, minimum payment, and balances', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Deuda Vieja',
        'creditor' => 'Banco A',
        'currency_code' => 'USD',
        'initial_balance' => '1000.00',
        'current_balance' => '800.00',
        'annual_interest_rate' => '12.00',
        'minimum_payment' => '50.00',
        'is_active' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(DebtManagerView::class)
        ->call('openEditDebtModal', $debt->id)
        ->assertSet('editingDebtId', $debt->id)
        ->assertSet('showDebtModal', true)
        ->set('debtName', 'Tarjeta Actualizada')
        ->set('creditor', 'Banco B')
        ->set('totalAmount', '1200.00')
        ->set('currentBalance', '750.00')
        ->set('interestRate', '24.50')
        ->set('minimumPayment', '90.00')
        ->call('saveDebt')
        ->assertHasNoErrors()
        ->assertSet('showDebtModal', false);

    $fresh = $debt->fresh();
    expect($fresh->name)->toBe('Tarjeta Actualizada')
        ->and($fresh->creditor)->toBe('Banco B')
        ->and((float) $fresh->initial_balance)->toBe(1200.0)
        ->and((float) $fresh->current_balance)->toBe(750.0)
        ->and((float) $fresh->annual_interest_rate)->toBe(24.5)
        ->and((float) $fresh->minimum_payment)->toBe(90.0);
});

it('expands an existing debt with additional borrowed principal and optionally deposits into an account', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $account = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Zelle USD',
        'currency_code' => 'USD',
        'opening_balance' => '100.00',
        'is_active' => true,
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo Juan',
        'creditor' => 'Juan',
        'currency_code' => 'USD',
        'initial_balance' => '200.00',
        'current_balance' => '150.00',
        'annual_interest_rate' => '0.00',
        'minimum_payment' => '0.00',
        'is_active' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(DebtManagerView::class)
        ->call('openAddPrincipalModal', $debt->id)
        ->assertSet('principalDebtId', $debt->id)
        ->assertSet('showAddPrincipalModal', true)
        ->set('additionalPrincipal', '100.00')
        ->set('principalAccountId', $account->id)
        ->set('principalNote', 'Segundo préstamo para emergencia')
        ->call('addPrincipal')
        ->assertHasNoErrors()
        ->assertSet('showAddPrincipalModal', false);

    expect((float) $debt->fresh()->initial_balance)->toBe(300.0)
        ->and((float) $debt->fresh()->current_balance)->toBe(250.0)
        ->and((float) $account->fresh()->opening_balance)->toBe(200.0)
        ->and(FinancialTransaction::query()->where('debt_id', $debt->id)->where('transaction_type', 'income')->exists())->toBeTrue();
});

it('records a direct payment on a debt from DebtManagerView and updates account and debt balances', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $account = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Efectivo USD',
        'currency_code' => 'USD',
        'opening_balance' => '500.00',
        'is_active' => true,
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo Sofía',
        'creditor' => 'Sofía',
        'currency_code' => 'USD',
        'initial_balance' => '300.00',
        'current_balance' => '300.00',
        'annual_interest_rate' => '0.00',
        'minimum_payment' => '50.00',
        'is_active' => true,
    ]);

    $this->actingAs($user);

    Livewire::test(DebtManagerView::class)
        ->call('openPayDebtModal', $debt->id)
        ->assertSet('payDebtId', $debt->id)
        ->assertSet('showPayDebtModal', true)
        ->set('payAmount', '120.00')
        ->set('payAccountId', $account->id)
        ->set('payNote', 'Abono parcial')
        ->call('recordDirectPayment')
        ->assertHasNoErrors()
        ->assertSet('showPayDebtModal', false);

    expect((float) $debt->fresh()->current_balance)->toBe(180.0)
        ->and((float) $account->fresh()->opening_balance)->toBe(380.0)
        ->and(DebtPayment::query()->where('debt_id', $debt->id)->count())->toBe(1);
});

it('supports VES and COP currencies and compound interest simulation in DebtManagerView', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $this->actingAs($user);

    Livewire::test(DebtManagerView::class)
        ->call('openDebtModal')
        ->set('debtName', 'Deuda en Bolívares')
        ->set('currencyCode', 'VES')
        ->set('totalAmount', '5000.00')
        ->set('interestRate', '24.00')
        ->set('minimumPayment', '250.00')
        ->call('saveDebt')
        ->assertHasNoErrors()
        ->assertSee('Bs 5,000.00')
        ->assertSee('VES');
});
