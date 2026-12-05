<?php

declare(strict_types=1);

use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Livewire\Budget\DashboardOverview;
use App\Models\Account;
use App\Models\BudgetItem;
use App\Models\User;
use App\Models\Workspace;
use Carbon\Carbon;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

it('builds explanatory Chart.js datasets for groups, Q1 vs Q2 flow, and multi-month evolution and updates reactively', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 10, 12, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Banco Principal',
        'currency_code' => 'USD',
        'opening_balance' => '1200.00',
        'is_active' => true,
    ]);

    // Previous month (November 2026)
    Carbon::setTestNow(Carbon::create(2026, 11, 10, 12, 0, 0));
    $novPeriod = app(EnsureCurrentBudgetPeriodAction::class)->execute($workspace->id);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'title' => 'Salario Nov',
        'item_type' => 'income',
        'amount_q1' => '500.00',
        'amount_q2' => '500.00',
        'status' => 'paid',
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'title' => 'Gastos Nov',
        'item_type' => 'expense',
        'amount_q1' => '200.00',
        'amount_q2' => '200.00',
        'status' => 'paid',
    ]);

    // Current month (December 2026)
    Carbon::setTestNow(Carbon::create(2026, 12, 10, 12, 0, 0));
    $decPeriod = app(EnsureCurrentBudgetPeriodAction::class)->execute($workspace->id);
    $essentials = $decPeriod->buckets()->where('key', 'essentials')->firstOrFail();

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $decPeriod->id,
        'title' => 'Salario Dic',
        'item_type' => 'income',
        'amount_q1' => '600.00',
        'amount_q2' => '600.00',
        'status' => 'paid',
    ]);

    $rent = BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $decPeriod->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Alquiler Dic',
        'item_type' => 'expense',
        'amount_q1' => '150.00',
        'amount_q2' => '100.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    $component = Livewire::test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Distribución por Grupos')
        ->assertSee('Radiografía Q1 vs. Q2')
        ->assertSee('Evolución Mensual')
        ->assertSee('chart-groups')
        ->assertSee('chart-quincena')
        ->assertSee('chart-monthly');

    $html = $component->html();
    expect(preg_match('/data-charts="([^"]+)"/', $html, $matches))->toBe(1);

    $charts = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true);
    expect($charts['quincenaFlow']['pending'])->toEqual([150.0, 100.0])
        ->and($charts['quincenaFlow']['paid'])->toEqual([0.0, 0.0])
        ->and($charts['quincenaFlow']['income'])->toEqual([600.0, 600.0])
        ->and($charts['monthlyTrend']['income'])->toEqual([1000.0, 1200.0])
        ->and($charts['monthlyTrend']['expenses'])->toEqual([400.0, 250.0])
        ->and($charts['groups']['labels'])->toContain('Gastos Esenciales');

    // Toggle rent from pending to paid and verify chart payload reacts immediately
    $component->call('toggleItemStatus', $rent->id);
    $updatedHtml = $component->html();
    expect(preg_match('/data-charts="([^"]+)"/', $updatedHtml, $updatedMatches))->toBe(1);

    $updatedCharts = json_decode(html_entity_decode($updatedMatches[1], ENT_QUOTES, 'UTF-8'), true);
    expect($updatedCharts['quincenaFlow']['paid'])->toEqual([150.0, 100.0])
        ->and($updatedCharts['quincenaFlow']['pending'])->toEqual([0.0, 0.0]);
});
