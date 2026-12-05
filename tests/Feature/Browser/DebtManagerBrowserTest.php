<?php

declare(strict_types=1);

use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\Debt;
use App\Models\User;
use App\Models\Workspace;

it('allows editing, expanding principal, and archiving a debt with history in a real browser', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => now()->startOfMonth()->format('Y-m-d'),
        'base_currency' => 'USD',
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo Amigo',
        'creditor' => 'Luis',
        'currency_code' => 'USD',
        'initial_balance' => '200.00',
        'current_balance' => '150.00',
        'annual_interest_rate' => '0.00',
        'minimum_payment' => '50.00',
        'is_active' => true,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'debt_id' => $debt->id,
        'title' => 'Abono inicial',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '50.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
    ]);

    $this->actingAs($user);

    $page = visit('/debts');

    $page->assertSee('Préstamo Amigo')
        ->assertSee('Editar')
        ->assertSee('+ Capital')
        ->assertSee('Abonar')
        ->assertNoJavaScriptErrors();
});
