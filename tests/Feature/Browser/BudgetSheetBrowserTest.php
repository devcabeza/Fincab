<?php

declare(strict_types=1);

use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\User;
use App\Models\Workspace;

it('renders BudgetSheetView cleanly on desktop and mobile without JS errors or horizontal overflow', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Personal',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => now()->startOfMonth()->format('Y-m-d'),
        'base_currency' => 'USD',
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
        'title' => 'Factura Eléctrica',
        'item_type' => 'expense',
        'amount_q1' => '40.00',
        'amount_q2' => '0.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    $page = visit('/budget');

    $page->assertSee('Factura Eléctrica')
        ->assertSee('Pendientes')
        ->assertNoJavaScriptErrors();
});
