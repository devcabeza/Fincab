<?php

declare(strict_types=1);

use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Livewire\Budget\BudgetSheetView;
use App\Livewire\Budget\DashboardOverview;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\User;
use App\Models\Workspace;
use Carbon\Carbon;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

it('creates default Excel-aligned expense groups and percentages on new period', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $period = app(EnsureCurrentBudgetPeriodAction::class)->execute($workspace->id);
    $buckets = $period->buckets()->orderBy('priority')->get()->keyBy('key');

    expect($buckets['essentials']->name)->toBe('Gastos Esenciales')
        ->and((float) $buckets['essentials']->allocation_percent)->toBe(15.0)
        ->and($buckets['priorities']->name)->toBe('Prioridades del Mes')
        ->and((float) $buckets['priorities']->allocation_percent)->toBe(60.0)
        ->and($buckets['digital_investments']->name)->toBe('Gastos de Side Projects')
        ->and((float) $buckets['digital_investments']->allocation_percent)->toBe(15.0)
        ->and($buckets['discretionary']->name)->toBe('Gastos Innecesarios / Entretenimiento')
        ->and((float) $buckets['discretionary']->allocation_percent)->toBe(10.0);
});

it('computes reference budget limit on Gastos Esenciales and renders Excel groups on DashboardOverview', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 5, 10, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $period = app(EnsureCurrentBudgetPeriodAction::class)->execute($workspace->id);
    $essentials = $period->buckets()->where('key', 'essentials')->firstOrFail();

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'title' => 'Remuneración Mensual',
        'item_type' => 'income',
        'amount_q1' => '300.00',
        'amount_q2' => '300.00',
        'status' => 'paid',
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $period->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'La Casa',
        'item_type' => 'expense',
        'amount_q1' => '25.00',
        'amount_q2' => '25.00',
        'status' => 'pending',
    ]);

    $this->actingAs($user);

    // 15% of $600 income = $90.00 limit; $50.00 spent => Disponible $40.00
    Livewire::test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Gastos Esenciales')
        ->assertSee('Prioridades del Mes')
        ->assertSee('Gastos de Side Projects')
        ->assertSee('Gastos Innecesarios / Entretenimiento')
        ->assertSee('$50.00 / $90.00')
        ->assertSee('Disponible: $40.00');
});

it('allows editing group names, percentages, and adding custom groups from UI and preserves them on next month rollover', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $novPeriod = app(EnsureCurrentBudgetPeriodAction::class)->execute($workspace->id);
    $sideProjects = $novPeriod->buckets()->where('key', 'digital_investments')->firstOrFail();

    $this->actingAs($user);

    Livewire::test(BudgetSheetView::class)
        ->call('openBucketsModal')
        ->set("editableBuckets.{$sideProjects->id}.name", 'Side Projects IA')
        ->set("editableBuckets.{$sideProjects->id}.allocation_percent", '20')
        ->set('newBucketName', 'Educación')
        ->set('newBucketPercent', '5')
        ->call('saveBuckets')
        ->assertHasNoErrors()
        ->assertSee('Side Projects IA')
        ->assertSee('Educación');

    expect($sideProjects->fresh()->name)->toBe('Side Projects IA')
        ->and((float) $sideProjects->fresh()->allocation_percent)->toBe(20.0)
        ->and(BudgetBucket::query()->where('budget_period_id', $novPeriod->id)->where('name', 'Educación')->exists())->toBeTrue();

    // Roll over to December: customized groups & percentages carry over
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 8, 0, 0));

    Livewire::test(DashboardOverview::class)
        ->assertSee('Side Projects IA')
        ->assertSee('Educación');

    $decPeriod = BudgetPeriod::query()
        ->where('workspace_id', $workspace->id)
        ->whereDate('period_start', '2026-12-01')
        ->firstOrFail();

    expect($decPeriod->buckets()->where('name', 'Side Projects IA')->where('allocation_percent', '20.00')->exists())->toBeTrue()
        ->and($decPeriod->buckets()->where('name', 'Educación')->exists())->toBeTrue();
});
