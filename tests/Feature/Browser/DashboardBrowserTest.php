<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\User;
use App\Models\Workspace;

it('renders the redesigned dashboard cockpit in a real browser without JS errors', function () {
    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Efectivo USD',
        'currency_code' => 'USD',
        'opening_balance' => '1000.00',
        'is_active' => true,
    ]);

    $period = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => now()->startOfMonth()->format('Y-m-d'),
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
        'title' => 'Alquiler Mensual',
        'item_type' => 'expense',
        'split_mode' => 'equal',
        'amount_q1' => '250.00',
        'amount_q2' => '250.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    $page = visit('/dashboard');

    $page->assertSee('Libre real tras pendientes')
        ->assertSee('Alquiler Mensual')
        ->assertSee('Distribución por Grupos')
        ->assertSee('Radiografía Q1 vs. Q2')
        ->assertSee('Evolución Mensual')
        ->assertPresent('#chart-groups')
        ->assertPresent('#chart-quincena')
        ->assertPresent('#chart-monthly')
        ->assertScript("Boolean(window.Chart && window.Chart.getChart(document.getElementById('chart-groups')))", true)
        ->assertScript("Boolean(window.Chart && window.Chart.getChart(document.getElementById('chart-quincena')))", true)
        ->assertScript("Boolean(window.Chart && window.Chart.getChart(document.getElementById('chart-monthly')))", true)
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});
