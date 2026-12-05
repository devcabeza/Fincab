<?php

declare(strict_types=1);

use App\Livewire\Budget\BudgetSheetView;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\Debt;
use App\Models\FinancialTransaction;
use App\Models\User;
use App\Models\Workspace;
use Carbon\Carbon;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

it('persists bucket, debt, and item type changes when editing an existing budget item', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 10, 12, 0, 0));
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

    $essentials = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'essentials',
        'name' => 'Gastos Esenciales',
        'priority' => 1,
    ]);

    $debtsBucket = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'key' => 'debts',
        'name' => 'Deudas',
        'priority' => 2,
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Tarjeta Visa',
        'currency_code' => 'USD',
        'initial_balance' => '500.00',
        'current_balance' => '500.00',
        'is_active' => true,
    ]);

    $item = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Partida Original',
        'item_type' => 'expense',
        'split_mode' => 'equal',
        'amount_q1' => '50.00',
        'amount_q2' => '50.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    Livewire::test(BudgetSheetView::class)
        ->call('openEditModal', $item->id)
        ->set('title', 'Abono Tarjeta Editado')
        ->set('bucketId', $debtsBucket->id)
        ->set('debtId', $debt->id)
        ->call('saveItem')
        ->assertHasNoErrors();

    $fresh = $item->fresh();
    expect($fresh->title)->toBe('Abono Tarjeta Editado')
        ->and($fresh->budget_bucket_id)->toBe($debtsBucket->id)
        ->and($fresh->debt_id)->toBe($debt->id);
});

it('safely deletes a paid budget item by reversing account and debt transactions without FK crash', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $account = Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Banco USD',
        'currency_code' => 'USD',
        'opening_balance' => '500.00',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-09-01',
        'base_currency' => 'USD',
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo Banco',
        'currency_code' => 'USD',
        'initial_balance' => '300.00',
        'current_balance' => '300.00',
        'is_active' => true,
    ]);

    $item = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'account_id' => $account->id,
        'debt_id' => $debt->id,
        'title' => 'Cuota Pagada',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '100.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
    ]);

    expect((float) $account->fresh()->opening_balance)->toBe(400.0)
        ->and((float) $debt->fresh()->current_balance)->toBe(200.0);

    $this->actingAs($user);

    Livewire::test(BudgetSheetView::class)
        ->call('deleteItem', $item->id)
        ->assertHasNoErrors();

    expect(BudgetItem::query()->find($item->id))->toBeNull()
        ->and(FinancialTransaction::query()->where('budget_item_id', $item->id)->exists())->toBeFalse()
        ->and((float) $account->fresh()->opening_balance)->toBe(500.0)
        ->and((float) $debt->fresh()->current_balance)->toBe(300.0);
});

it('filters budget items by search query and payment status in BudgetSheetView', function () {
    Carbon::setTestNow(Carbon::create(2026, 9, 10, 12, 0, 0));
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

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'title' => 'Alquiler Apartamento',
        'item_type' => 'expense',
        'amount_q1' => '300.00',
        'amount_q2' => '0.00',
        'status' => 'pending',
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'title' => 'Internet Fibra',
        'item_type' => 'expense',
        'amount_q1' => '45.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
    ]);

    $this->actingAs($user);

    Livewire::test(BudgetSheetView::class)
        ->set('statusFilter', 'pending')
        ->assertSee('Alquiler Apartamento')
        ->assertDontSee('Internet Fibra')
        ->set('statusFilter', 'all')
        ->set('search', 'Fibra')
        ->assertSee('Internet Fibra')
        ->assertDontSee('Alquiler Apartamento');
});
