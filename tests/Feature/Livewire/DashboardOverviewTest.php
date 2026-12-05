<?php

declare(strict_types=1);

use App\Livewire\Budget\DashboardOverview;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\CurrencyRate;
use App\Models\Debt;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Carbon\Carbon;
use Livewire\Livewire;

it('auto-detects active quincena and computes free cash after pending items for Q1 and Q2', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 4, 12, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Cuenta USD',
        'currency_code' => 'USD',
        'opening_balance' => '1000.00',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-09-01',
        'base_currency' => 'USD',
        'debt_strategy' => 'avalanche',
    ]);

    $essentials = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'essentials',
        'name' => 'Gastos Esenciales',
        'priority' => 1,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Alquiler Q1',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '350.00',
        'amount_q2' => '0.00',
        'status' => 'pending',
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Internet Q2',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '0.00',
        'amount_q2' => '80.00',
        'status' => 'pending',
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Mercado Ya Pagado',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '150.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
    ]);

    $this->actingAs($user);

    // Day 4 => auto-detect Q1: paid 150.00 already deducted account balance to 850.00; pending = 350.00 => free = 500.00
    Livewire::test(DashboardOverview::class)
        ->assertOk()
        ->assertSet('selectedQuincena', 'q1')
        ->assertSee('Alquiler Q1')
        ->assertDontSee('Internet Q2')
        ->assertSee('500.00')
        ->assertSee('350.00')
        ->assertSee('150.00')
        ->call('switchQuincena', 'q2')
        ->assertSet('selectedQuincena', 'q2')
        ->assertSee('Internet Q2')
        ->assertDontSee('Alquiler Q1')
        ->assertSee('770.00')
        ->assertSee('80.00');

    Carbon::setTestNow();
});

it('allows 1-click payment toggle from the pending queue and updates debt and account balances', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 4, 12, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $account = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Banesco USD',
        'currency_code' => 'USD',
        'opening_balance' => '500.00',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-09-01',
        'base_currency' => 'USD',
        'debt_strategy' => 'avalanche',
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo Personal',
        'currency_code' => 'USD',
        'initial_balance' => '1000.00',
        'current_balance' => '400.00',
        'annual_interest_rate' => '18.00',
        'minimum_payment' => '100.00',
        'is_active' => true,
    ]);

    $item = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'account_id' => $account->id,
        'debt_id' => $debt->id,
        'title' => 'Cuota Préstamo',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '100.00',
        'amount_q2' => '0.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    Livewire::test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Cuota Préstamo')
        ->call('toggleItemStatus', $item->id)
        ->assertHasNoErrors();

    expect($item->fresh()->status)->toBe('paid')
        ->and((float) $debt->fresh()->current_balance)->toBe(300.0)
        ->and((float) $account->fresh()->opening_balance)->toBe(400.0)
        ->and(FinancialTransaction::query()->where('budget_item_id', $item->id)->exists())->toBeTrue();

    Carbon::setTestNow();
});

it('displays multi-currency account breakdown and recent transactions', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 4, 12, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    CurrencyRate::query()->create([
        'from_currency' => 'VES',
        'to_currency' => 'USD',
        'source' => 'bcv',
        'quote_rate' => '100.00000000',
        'rate' => '0.010000000000',
        'effective_on' => now()->toDateString(),
    ]);

    $vesAccount = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Mercantil Bs',
        'currency_code' => 'VES',
        'opening_balance' => '5000.00',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-09-01',
        'base_currency' => 'USD',
    ]);

    FinancialTransaction::query()->create([
        'workspace_id' => $workspace->id,
        'account_id' => $vesAccount->id,
        'transaction_type' => 'expense',
        'amount_original' => '2000.00',
        'currency_code' => 'VES',
        'exchange_rate_to_usd' => '0.010000000000',
        'amount_usd' => '20.00',
        'account_amount' => '2000.00',
        'account_currency_code' => 'VES',
        'occurred_at' => now(),
        'notes' => 'Pago Farmacia',
    ]);

    $this->actingAs($user);

    Livewire::test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Mercantil Bs')
        ->assertSee('5,000.00')
        ->assertSee('50.00')
        ->assertSee('Pago Farmacia');

    Carbon::setTestNow();
});

it('supports bucket, quincena split, income type, and COP official rate in quick entry without crashing on blocked leisure', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 20, 12, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    CurrencyRate::query()->create([
        'from_currency' => 'COP',
        'to_currency' => 'USD',
        'source' => 'official',
        'quote_rate' => '4000.00000000',
        'rate' => '0.000250000000',
        'effective_on' => now()->toDateString(),
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-09-01',
        'base_currency' => 'USD',
    ]);

    $essentials = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'essentials',
        'name' => 'Gastos Esenciales',
        'priority' => 1,
    ]);

    $discretionary = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'discretionary',
        'name' => 'Ocio y Variables',
        'priority' => 4,
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Tarjeta Pendiente Q1',
        'currency_code' => 'USD',
        'initial_balance' => '500.00',
        'current_balance' => '500.00',
        'minimum_payment' => '50.00',
        'is_active' => true,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'debt_id' => $debt->id,
        'title' => 'Cuota Mínima Q1',
        'item_type' => 'expense',
        'amount_q1' => '50.00',
        'amount_q2' => '0.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    // 1. Create a Q2 expense in COP using official TRM rate into essentials bucket
    Livewire::test(DashboardOverview::class)
        ->call('openQuickEntry', $essentials->id)
        ->set('quickCurrency', 'COP')
        ->call('selectQuickRateSource', 'official')
        ->set('quickLocalAmount', '200000.00')
        ->assertSet('quickAmount', '50.00')
        ->set('quickTitle', 'Mercado en Colombia')
        ->set('quickSplitMode', 'q2')
        ->set('quickStatus', 'pending')
        ->call('saveQuickEntry')
        ->assertHasNoErrors();

    $copItem = BudgetItem::query()->where('title', 'Mercado en Colombia')->first();
    expect($copItem)->not->toBeNull()
        ->and($copItem->budget_bucket_id)->toBe($essentials->id)
        ->and((float) $copItem->amount_q1)->toBe(0.0)
        ->and((float) $copItem->amount_q2)->toBe(50.0)
        ->and($copItem->status)->toBe('pending');

    // 2. Blocked discretionary expense after day 15 should add validation error gracefully
    Livewire::test(DashboardOverview::class)
        ->call('openQuickEntry', $discretionary->id)
        ->set('quickTitle', 'Cine')
        ->set('quickAmount', '20.00')
        ->set('quickSplitMode', 'q2')
        ->call('saveQuickEntry')
        ->assertHasErrors(['quickTitle']);

    Carbon::setTestNow();
});
