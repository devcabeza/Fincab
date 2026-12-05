<?php

declare(strict_types=1);

use App\Application\Goal\Actions\CreateGoalAction;
use App\Application\Goal\Actions\SimulateGoalScenarioAction;
use App\Application\Goal\DTOs\CreateGoalDTO;
use App\Application\Goal\DTOs\SimulateGoalDTO;
use App\Domain\Goal\Enums\GoalType;
use App\Livewire\Goals\GoalsDashboard;
use App\Models\Account;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->workspace = Workspace::query()->create([
        'owner_id' => $this->user->id,
        'name' => 'Finanzas Personales',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);
});

test('can edit an existing goal from goals dashboard', function () {
    $goal = app(CreateGoalAction::class)->execute(new CreateGoalDTO(
        workspaceId: $this->workspace->id,
        name: 'Laptop Antigua',
        type: GoalType::TargetAmount,
        targetAmount: '1500.00',
        plannedMonthlyQuota: '150.00',
        startDate: '2026-01-01',
        targetDate: '2026-12-01',
    ));

    Livewire::actingAs($this->user)
        ->test(GoalsDashboard::class)
        ->call('openEditGoalModal', $goal->id)
        ->assertSet('editingGoalId', $goal->id)
        ->set('name', 'MacBook Pro Actualizada')
        ->set('targetAmount', '2200.00')
        ->set('plannedMonthlyQuota', '220.00')
        ->set('notes', 'Edición desde modal')
        ->call('saveGoal')
        ->assertHasNoErrors()
        ->assertSee('MacBook Pro Actualizada')
        ->assertSee('2,200.00');

    $fresh = $goal->fresh();
    expect($fresh->name)->toBe('MacBook Pro Actualizada')
        ->and((float) $fresh->target_amount)->toBe(2200.0)
        ->and((float) $fresh->planned_monthly_quota)->toBe(220.0);
});

test('can delete goal without history and archive or restore goal with contributions', function () {
    $emptyGoal = app(CreateGoalAction::class)->execute(new CreateGoalDTO(
        workspaceId: $this->workspace->id,
        name: 'Meta Temporal',
        type: GoalType::TargetAmount,
        targetAmount: '500.00',
        plannedMonthlyQuota: '50.00',
        startDate: '2026-01-01',
        targetDate: '2026-10-01',
    ));

    $fundedGoal = app(CreateGoalAction::class)->execute(new CreateGoalDTO(
        workspaceId: $this->workspace->id,
        name: 'Fondo Con Historial',
        type: GoalType::TargetAmount,
        targetAmount: '1000.00',
        plannedMonthlyQuota: '100.00',
        startDate: '2026-01-01',
        targetDate: '2026-10-01',
    ));

    GoalContribution::query()->create([
        'workspace_id' => $this->workspace->id,
        'goal_id' => $fundedGoal->id,
        'amount' => '150.00000000',
        'currency_code' => 'USD',
        'occurred_at' => now(),
        'notes' => 'Primer abono',
    ]);
    $fundedGoal->update(['current_amount' => '150.00000000']);

    Livewire::actingAs($this->user)
        ->test(GoalsDashboard::class)
        ->assertSee('Primer abono')
        ->call('deleteGoal', $emptyGoal->id)
        ->call('deleteGoal', $fundedGoal->id)
        ->assertSee('Ver archivadas (1)')
        ->set('feedbackMessage', null)
        ->assertDontSee('Meta Temporal')
        ->assertDontSee('Fondo Con Historial')
        ->set('showArchived', true)
        ->assertSee('Fondo Con Historial')
        ->call('restoreGoal', $fundedGoal->id)
        ->set('showArchived', false)
        ->assertSee('Fondo Con Historial');

    expect(Goal::query()->find($emptyGoal->id))->toBeNull()
        ->and($fundedGoal->fresh()->is_active)->toBeTrue();
});

test('can create and display monthly revenue goal and custom currency goal', function () {
    Livewire::actingAs($this->user)
        ->test(GoalsDashboard::class)
        ->call('openCreateModal')
        ->set('type', 'monthly_revenue')
        ->set('name', 'Meta Freelance Mensual')
        ->set('monthlyTarget', '4500.00')
        ->set('currencyCode', 'COP')
        ->call('saveGoal')
        ->assertHasNoErrors()
        ->assertSee('Meta Freelance Mensual')
        ->assertSee('4,500.00')
        ->assertSee('COP');

    $this->assertDatabaseHas('goals', [
        'workspace_id' => $this->workspace->id,
        'name' => 'Meta Freelance Mensual',
        'type' => 'monthly_revenue',
        'currency_code' => 'COP',
    ]);
});

test('can deduct goal contribution from an active liquidity account', function () {
    $account = Account::query()->create([
        'workspace_id' => $this->workspace->id,
        'name' => 'Banesco USD',
        'currency_code' => 'USD',
        'opening_balance' => '800.00000000',
        'is_active' => true,
    ]);

    $goal = app(CreateGoalAction::class)->execute(new CreateGoalDTO(
        workspaceId: $this->workspace->id,
        name: 'Reserva Emergencia',
        type: GoalType::TargetAmount,
        targetAmount: '1000.00',
        plannedMonthlyQuota: '100.00',
        startDate: '2026-01-01',
        targetDate: '2026-12-01',
    ));

    Livewire::actingAs($this->user)
        ->test(GoalsDashboard::class)
        ->call('openContributeModal', $goal->id)
        ->set('contributionAmount', '200.00')
        ->set('contributionAccountId', $account->id)
        ->set('contributionNotes', 'Apartado Q1')
        ->call('contribute')
        ->assertHasNoErrors();

    expect((float) $goal->fresh()->current_amount)->toBe(200.0)
        ->and((float) $account->fresh()->opening_balance)->toBe(600.0);

    $this->assertDatabaseHas('financial_transactions', [
        'workspace_id' => $this->workspace->id,
        'account_id' => $account->id,
        'transaction_type' => 'expense',
    ]);
});

test('what-if simulator rejects goals from another workspace', function () {
    $otherUser = User::factory()->create();
    $otherWorkspace = Workspace::query()->create([
        'owner_id' => $otherUser->id,
        'name' => 'Ajeno',
        'type' => 'personal',
        'base_currency' => 'USD',
    ]);

    $foreignGoal = app(CreateGoalAction::class)->execute(new CreateGoalDTO(
        workspaceId: $otherWorkspace->id,
        name: 'Meta Ajena',
        type: GoalType::TargetAmount,
        targetAmount: '1000.00',
        plannedMonthlyQuota: '100.00',
        startDate: '2026-01-01',
        targetDate: '2026-12-01',
    ));

    expect(fn () => app(SimulateGoalScenarioAction::class)->execute(new SimulateGoalDTO(
        goalId: $foreignGoal->id,
        simulatedMonthlyContribution: '200.00',
        oneOffContribution: '0.00',
        workspaceId: $this->workspace->id,
    )))->toThrow(ModelNotFoundException::class);
});
