<?php

declare(strict_types=1);

use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Application\Budget\Actions\GetLiquidityMetricsAction;
use App\Domain\Goal\Enums\GoalType;
use App\Livewire\Budget\BudgetSheetView;
use App\Livewire\Budget\DashboardOverview;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\CurrencyRate;
use App\Models\Debt;
use App\Models\Goal;
use App\Models\User;
use App\Models\Workspace;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Livewire\Livewire;

afterEach(function () {
    Carbon::setTestNow();
});

test('scheduler registers monthly budget rollover command on the 1st of every month', function () {
    $schedule = app(Schedule::class);
    $events = collect($schedule->events());

    $rolloverEvent = $events->first(
        fn ($event) => str_contains((string) $event->command, 'budget:rollover-month')
    );

    expect($rolloverEvent)->not->toBeNull()
        ->and($rolloverEvent->expression)->toBe('5 0 1 * *');
});

test('budget:rollover-month command automatically starts a new monthly sheet from previous month and is idempotent', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 0, 5, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $novPeriod = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-11-01',
        'base_currency' => 'USD',
        'debt_strategy' => 'snowball',
    ]);

    $essentials = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'key' => 'essentials',
        'name' => 'Gastos Esenciales',
        'priority' => 1,
    ]);

    $archivedDebt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Deuda Saldada y Archivada',
        'currency_code' => 'USD',
        'initial_balance' => '500.00',
        'current_balance' => '0.00',
        'is_active' => false,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Alquiler Mensual',
        'item_type' => 'expense',
        'split_mode' => 'equal',
        'amount_q1' => '300.00',
        'amount_q2' => '300.00',
        'status' => 'paid',
        'is_recurring' => true,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Compra Única Noviembre',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '85.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
        'is_recurring' => false,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'budget_bucket_id' => $essentials->id,
        'debt_id' => $archivedDebt->id,
        'title' => 'Cuota Deuda Archivada',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '100.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
        'is_recurring' => true,
    ]);

    $this->artisan('budget:rollover-month')->assertSuccessful();
    $this->artisan('budget:rollover-month')->assertSuccessful();

    $decPeriods = BudgetPeriod::query()
        ->where('workspace_id', $workspace->id)
        ->whereDate('period_start', '2026-12-01')
        ->get();

    expect($decPeriods)->toHaveCount(1);

    $decPeriod = $decPeriods->first();
    expect($decPeriod->debt_strategy)->toBe('snowball')
        ->and($decPeriod->buckets()->count())->toBe(1);

    $decItems = $decPeriod->items()->get();
    expect($decItems)->toHaveCount(1)
        ->and($decItems->first()->title)->toBe('Alquiler Mensual')
        ->and($decItems->first()->status)->toBe('pending')
        ->and($decItems->first()->amount_q1)->toBe('300.00000000');
});

test('opening DashboardOverview or BudgetSheetView on the 1st of a new month automatically initiates the new sheet', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $novPeriod = BudgetPeriod::query()->create([
        'workspace_id' => $workspace->id,
        'period_start' => '2026-11-01',
        'base_currency' => 'USD',
    ]);

    $essentials = BudgetBucket::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'key' => 'essentials',
        'name' => 'Gastos Esenciales',
        'priority' => 1,
    ]);

    BudgetItem::query()->create([
        'workspace_id' => $workspace->id,
        'budget_period_id' => $novPeriod->id,
        'budget_bucket_id' => $essentials->id,
        'title' => 'Internet Fibra',
        'item_type' => 'expense',
        'split_mode' => 'manual',
        'amount_q1' => '45.00',
        'amount_q2' => '0.00',
        'status' => 'paid',
        'is_recurring' => true,
    ]);

    $this->actingAs($user);

    $dashboard = Livewire::test(DashboardOverview::class);
    $decPeriod = BudgetPeriod::query()
        ->where('workspace_id', $workspace->id)
        ->whereDate('period_start', '2026-12-01')
        ->first();

    expect($decPeriod)->not->toBeNull();
    $dashboard->assertSet('selectedPeriodId', $decPeriod->id)
        ->assertSee('Internet Fibra');

    Livewire::test(BudgetSheetView::class)
        ->assertSet('selectedPeriodId', $decPeriod->id)
        ->assertSee('Internet Fibra');

    // Explicit historical navigation preserves previous period view
    Livewire::test(BudgetSheetView::class, ['periodId' => $novPeriod->id])
        ->assertSet('selectedPeriodId', $novPeriod->id);
});

test('brand new workspace receives current month sheet with default waterfall buckets', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0));

    $user = User::factory()->create();
    $workspace = Workspace::query()->create([
        'owner_id' => $user->id,
        'name' => 'Nuevo Workspace',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $period = app(EnsureCurrentBudgetPeriodAction::class)->execute($workspace->id);

    expect($period->period_start->format('Y-m-d'))->toBe('2026-12-01')
        ->and($period->buckets()->count())->toBe(5)
        ->and($period->buckets()->pluck('key')->all())->toContain('essentials', 'debts', 'priorities', 'digital_investments', 'discretionary');
});

test('accounts, debts, and goals stay global across months while accounts USD total is carried-over savings and sheet only carries recurring expenses', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0));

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

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Cuenta Bancaria USD',
        'currency_code' => 'USD',
        'opening_balance' => '500.00',
        'is_active' => true,
    ]);

    Account::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Cuenta VES',
        'currency_code' => 'VES',
        'opening_balance' => '25000.00',
        'is_active' => true,
    ]);

    $debt = Debt::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Préstamo Personal',
        'currency_code' => 'USD',
        'initial_balance' => '1000.00',
        'current_balance' => '900.00',
        'minimum_payment' => '100.00',
        'annual_interest_rate' => '12.00',
        'is_active' => true,
    ]);

    $goal = Goal::query()->create([
        'workspace_id' => $workspace->id,
        'name' => 'Fondo Emergencia',
        'type' => GoalType::TargetAmount,
        'currency_code' => 'USD',
        'target_amount' => '1000.00',
        'current_amount' => '200.00',
        'start_date' => '2026-10-01',
        'target_date' => '2027-06-01',
        'is_active' => true,
    ]);

    $this->actingAs($user);

    // November entries: non-recurring income/expense (default false) + recurring rent (true)
    Livewire::test(BudgetSheetView::class)
        ->assertSet('isRecurring', false)
        ->call('openCreateModal')
        ->set('itemType', 'income')
        ->set('title', 'Venta Puntual Nov')
        ->set('totalAmount', '1200.00')
        ->call('saveItem')
        ->call('openCreateModal')
        ->set('itemType', 'expense')
        ->set('title', 'Almuerzo Nov')
        ->set('totalAmount', '25.00')
        ->call('saveItem')
        ->call('openCreateModal')
        ->set('itemType', 'expense')
        ->set('title', 'Alquiler Mensual')
        ->set('totalAmount', '400.00')
        ->set('isRecurring', true)
        ->call('saveItem')
        ->assertHasNoErrors();

    // Advance to December 1st
    Carbon::setTestNow(Carbon::create(2026, 12, 1, 0, 5, 0));

    $decSheet = Livewire::test(BudgetSheetView::class)
        ->assertSee('diciembre 2026')
        ->assertSee('Alquiler Mensual')
        ->assertSee('Préstamo Personal')
        ->assertDontSee('Venta Puntual Nov')
        ->assertDontSee('Almuerzo Nov')
        ->assertSee('Ahorro arrastrado en cuentas (USD)')
        ->assertSee('750.00');

    $decPeriod = BudgetPeriod::query()
        ->where('workspace_id', $workspace->id)
        ->whereDate('period_start', '2026-12-01')
        ->firstOrFail();

    $metrics = app(GetLiquidityMetricsAction::class)->execute($workspace->id, $decPeriod->id);

    // Global Accounts USD ($500 USD + 25,000 VES / 100 = $750 USD) is carried-over savings, NOT Nov synthetic diff ($1,200 - $425)
    expect((float) $metrics->previousPeriodSavings)->toBe(750.0)
        ->and($debt->fresh()->is_active)->toBeTrue()
        ->and($goal->fresh()->is_active)->toBeTrue()
        ->and((float) $goal->fresh()->current_amount)->toBe(200.0);
});
