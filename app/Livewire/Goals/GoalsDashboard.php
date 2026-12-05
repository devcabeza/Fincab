<?php

declare(strict_types=1);

namespace App\Livewire\Goals;

use App\Application\Goal\Actions\ContributeToGoalAction;
use App\Application\Goal\Actions\CreateGoalAction;
use App\Application\Goal\Actions\GetGoalsOverviewAction;
use App\Application\Goal\Actions\SimulateGoalScenarioAction;
use App\Application\Goal\Actions\UpdateGoalAction;
use App\Application\Goal\DTOs\ContributeToGoalDTO;
use App\Application\Goal\DTOs\CreateGoalDTO;
use App\Application\Goal\DTOs\GoalOverviewDTO;
use App\Application\Goal\DTOs\SimulateGoalDTO;
use App\Application\Goal\DTOs\UpdateGoalDTO;
use App\Domain\Goal\Enums\GoalType;
use App\Domain\Goal\Exceptions\GoalContributionBlockedByDebtException;
use App\Domain\Goal\Exceptions\InvalidGoalTargetException;
use App\Models\Account;
use App\Models\Goal;
use App\Models\Workspace;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sistema de Objetivos y Metas | Fincab')]
class GoalsDashboard extends Component
{
    public ?int $selectedWorkspaceId = null;

    public bool $showCreateModal = false;

    public bool $showContributeModal = false;

    public bool $showArchived = false;

    public ?int $editingGoalId = null;

    public ?int $selectedGoalId = null;

    // Create / Edit Goal form state
    public string $name = '';

    public string $type = 'target_amount';

    public string $targetAmount = '';

    public string $monthlyTarget = '';

    public string $plannedMonthlyQuota = '';

    public string $startDate = '';

    public string $targetDate = '';

    public string $currencyCode = 'USD';

    public string $notes = '';

    // Contribute form state
    public string $contributionAmount = '';

    public string $contributionNotes = '';

    public ?int $contributionAccountId = null;

    // What-If Simulator state
    public ?int $simulatingGoalId = null;

    public string $simulatedMonthly = '100.00';

    public string $simulatedOneOff = '0.00';

    /** @var array<string, mixed>|null */
    public ?array $simulationResult = null;

    public ?string $feedbackMessage = null;

    public ?string $feedbackType = null; // 'success' | 'error'

    public function mount(GetGoalsOverviewAction $overviewAction): void
    {
        $user = Auth::user();
        if ($user) {
            $workspace = $user->workspaces()->first();
            if (! $workspace) {
                $workspace = Workspace::query()->create([
                    'owner_id' => $user->id,
                    'name' => 'Finanzas Personales',
                    'type' => 'personal',
                    'base_currency' => 'USD',
                ]);
            }

            $this->selectedWorkspaceId = $workspace->id;
        }

        $this->startDate = now()->format('Y-m-d');
        $this->targetDate = now()->addMonths(10)->format('Y-m-d');

        $this->initializeDefaultSimulation($overviewAction);
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset([
            'editingGoalId',
            'name',
            'targetAmount',
            'monthlyTarget',
            'plannedMonthlyQuota',
            'notes',
            'feedbackMessage',
            'feedbackType',
        ]);
        $this->type = 'target_amount';
        $this->currencyCode = 'USD';
        $this->startDate = now()->format('Y-m-d');
        $this->targetDate = now()->addMonths(10)->format('Y-m-d');
        $this->showCreateModal = true;
    }

    public function openEditGoalModal(int $goalId): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $goal = Goal::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->findOrFail($goalId);

        $this->resetValidation();
        $this->feedbackMessage = null;
        $this->editingGoalId = $goal->id;
        $this->name = $goal->name;
        $this->type = $goal->type->value;
        $this->currencyCode = strtoupper($goal->currency_code);
        $this->targetAmount = (float) $goal->target_amount > 0 ? number_format((float) $goal->target_amount, 2, '.', '') : '';
        $this->monthlyTarget = (float) $goal->monthly_target > 0 ? number_format((float) $goal->monthly_target, 2, '.', '') : '';
        $this->plannedMonthlyQuota = (float) $goal->planned_monthly_quota > 0 ? number_format((float) $goal->planned_monthly_quota, 2, '.', '') : '';
        $this->startDate = $goal->start_date->toDateString();
        $this->targetDate = $goal->target_date?->toDateString() ?? now()->addMonths(6)->format('Y-m-d');
        $this->notes = $goal->notes ?? '';
        $this->showCreateModal = true;
    }

    public function createGoal(CreateGoalAction $action, UpdateGoalAction $updateAction, GetGoalsOverviewAction $overviewAction): void
    {
        $this->saveGoal($action, $updateAction, $overviewAction);
    }

    public function saveGoal(CreateGoalAction $createAction, UpdateGoalAction $updateAction, GetGoalsOverviewAction $overviewAction): void
    {
        $this->feedbackMessage = null;

        $rules = [
            'name' => 'required|string|min:2|max:120',
            'type' => 'required|in:target_amount,monthly_revenue',
            'currencyCode' => 'required|in:USD,VES,COP',
        ];

        if ($this->type === 'target_amount') {
            $rules['targetAmount'] = 'required|numeric|min:0.01';
            $rules['targetDate'] = 'required|date|after:startDate';
            $rules['plannedMonthlyQuota'] = 'nullable|numeric|min:0';
        } else {
            $rules['monthlyTarget'] = 'required|numeric|min:0.01';
        }

        $this->validate($rules, [
            'name.required' => 'El nombre de la meta es obligatorio.',
            'targetAmount.required' => 'El monto objetivo es requerido.',
            'targetAmount.min' => 'El monto debe ser mayor a 0.',
            'targetDate.required' => 'La fecha límite es obligatoria.',
            'targetDate.after' => 'La fecha límite debe ser posterior a la fecha de inicio.',
            'monthlyTarget.required' => 'El objetivo de facturación mensual es requerido.',
            'monthlyTarget.min' => 'El objetivo mensual debe ser mayor a 0.',
        ]);

        try {
            $goalType = GoalType::from($this->type);

            if ($this->editingGoalId !== null) {
                $updateAction->execute(new UpdateGoalDTO(
                    workspaceId: (int) $this->selectedWorkspaceId,
                    goalId: $this->editingGoalId,
                    name: $this->name,
                    type: $goalType,
                    targetAmount: $this->type === 'target_amount' ? (string) $this->targetAmount : null,
                    monthlyTarget: $this->type === 'monthly_revenue' ? (string) $this->monthlyTarget : null,
                    plannedMonthlyQuota: $this->plannedMonthlyQuota !== '' ? (string) $this->plannedMonthlyQuota : null,
                    startDate: $this->startDate,
                    targetDate: $this->type === 'target_amount' ? $this->targetDate : null,
                    currencyCode: $this->currencyCode,
                    notes: $this->notes,
                ));

                $this->feedbackMessage = 'Meta actualizada correctamente.';
            } else {
                $createAction->execute(new CreateGoalDTO(
                    workspaceId: (int) $this->selectedWorkspaceId,
                    name: $this->name,
                    type: $goalType,
                    targetAmount: $this->type === 'target_amount' ? (string) $this->targetAmount : null,
                    monthlyTarget: $this->type === 'monthly_revenue' ? (string) $this->monthlyTarget : null,
                    plannedMonthlyQuota: ! empty($this->plannedMonthlyQuota) ? (string) $this->plannedMonthlyQuota : null,
                    startDate: $this->startDate,
                    targetDate: $this->type === 'target_amount' ? $this->targetDate : null,
                    currencyCode: $this->currencyCode,
                    notes: $this->notes,
                ));

                $this->feedbackMessage = 'Meta creada con éxito y añadida a tu plan financiero.';
            }

            $this->showCreateModal = false;
            $this->editingGoalId = null;
            $this->feedbackType = 'success';

            $this->initializeDefaultSimulation($overviewAction);
        } catch (InvalidGoalTargetException $e) {
            if ($this->type === 'monthly_revenue') {
                $this->addError('monthlyTarget', $e->getMessage());
            } else {
                $this->addError('targetAmount', $e->getMessage());
            }
        }
    }

    public function deleteGoal(int $goalId, GetGoalsOverviewAction $overviewAction): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $goal = Goal::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->findOrFail($goalId);

        if ($goal->contributions()->exists()) {
            $goal->update(['is_active' => false]);
            $this->feedbackMessage = "Meta «{$goal->name}» archivada para conservar su historial de aportes.";
        } else {
            $goalName = $goal->name;
            $goal->delete();
            $this->feedbackMessage = "Meta «{$goalName}» eliminada definitivamente.";
        }

        $this->feedbackType = 'success';

        if ($this->simulatingGoalId === $goalId) {
            $this->simulatingGoalId = null;
            $this->simulationResult = null;
        }

        $this->initializeDefaultSimulation($overviewAction);
    }

    public function restoreGoal(int $goalId, GetGoalsOverviewAction $overviewAction): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $goal = Goal::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->findOrFail($goalId);

        $goal->update(['is_active' => true]);

        $this->feedbackMessage = "Meta «{$goal->name}» restaurada a tus objetivos activos.";
        $this->feedbackType = 'success';

        $this->initializeDefaultSimulation($overviewAction);
    }

    public function openContributeModal(int $goalId): void
    {
        $this->resetValidation();
        $this->selectedGoalId = $goalId;
        $this->contributionAmount = '';
        $this->contributionNotes = '';
        $this->contributionAccountId = null;
        $this->feedbackMessage = null;
        $this->showContributeModal = true;
    }

    public function contribute(ContributeToGoalAction $action, GetGoalsOverviewAction $overviewAction): void
    {
        $this->validate([
            'contributionAmount' => 'required|numeric|min:0.01',
            'contributionAccountId' => 'nullable|integer',
        ], [
            'contributionAmount.required' => 'El monto a apartar es requerido.',
            'contributionAmount.min' => 'El monto debe ser mayor a cero.',
        ]);

        try {
            $action->execute(new ContributeToGoalDTO(
                workspaceId: (int) $this->selectedWorkspaceId,
                goalId: (int) $this->selectedGoalId,
                amount: (string) $this->contributionAmount,
                notes: $this->contributionNotes,
                accountId: $this->contributionAccountId ? (int) $this->contributionAccountId : null,
            ));

            $usedAccount = $this->contributionAccountId !== null;
            $this->showContributeModal = false;
            $this->contributionAccountId = null;
            $this->feedbackMessage = $usedAccount
                ? 'Aporte registrado y descontado de tu cuenta correctamente.'
                : 'Aporte registrado correctamente en tu sobre virtual.';
            $this->feedbackType = 'success';

            if ($usedAccount) {
                $this->dispatch('account-updated');
            }

            $this->initializeDefaultSimulation($overviewAction);
        } catch (GoalContributionBlockedByDebtException|InvalidArgumentException $e) {
            $this->feedbackMessage = $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function selectGoalForSimulation(int $goalId, SimulateGoalScenarioAction $simulateAction): void
    {
        if (! $this->selectedWorkspaceId) {
            return;
        }

        $goal = Goal::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->find($goalId);

        if (! $goal) {
            return;
        }

        $this->simulatingGoalId = $goalId;
        if (bccomp((string) $goal->planned_monthly_quota, '0', 8) > 0) {
            $this->simulatedMonthly = (string) round((float) $goal->planned_monthly_quota, 2);
        } else {
            $this->simulatedMonthly = '100.00';
        }
        $this->simulatedOneOff = '0.00';
        $this->runSimulation($simulateAction);
    }

    public function updatedSimulatedMonthly(): void
    {
        $this->runSimulation(app(SimulateGoalScenarioAction::class));
    }

    public function updatedSimulatedOneOff(): void
    {
        $this->runSimulation(app(SimulateGoalScenarioAction::class));
    }

    public function runSimulation(SimulateGoalScenarioAction $simulateAction): void
    {
        if (! $this->simulatingGoalId || ! $this->selectedWorkspaceId) {
            $this->simulationResult = null;

            return;
        }

        $monthly = is_numeric($this->simulatedMonthly) && (float) $this->simulatedMonthly > 0
            ? (string) $this->simulatedMonthly
            : '1.00';

        $oneOff = is_numeric($this->simulatedOneOff) && (float) $this->simulatedOneOff >= 0
            ? (string) $this->simulatedOneOff
            : '0.00';

        try {
            $this->simulationResult = $simulateAction->execute(new SimulateGoalDTO(
                goalId: $this->simulatingGoalId,
                simulatedMonthlyContribution: $monthly,
                oneOffContribution: $oneOff,
                workspaceId: $this->selectedWorkspaceId,
            ));
        } catch (\Throwable) {
            $this->simulationResult = null;
        }
    }

    private function initializeDefaultSimulation(GetGoalsOverviewAction $overviewAction): void
    {
        if ($this->selectedWorkspaceId) {
            $overview = $overviewAction->execute($this->selectedWorkspaceId);
            if (! empty($overview->sinkingFundGoals)) {
                $firstGoal = $overview->sinkingFundGoals[0];
                $this->simulatingGoalId = (int) $firstGoal['id'];
                $quota = (float) $firstGoal['planned_monthly_quota'];
                $this->simulatedMonthly = $quota >= 1 ? (string) round($quota, 2) : '100.00';
                $this->simulatedOneOff = '0.00';
                $this->runSimulation(app(SimulateGoalScenarioAction::class));
            }
        }
    }

    public function render(GetGoalsOverviewAction $overviewAction): View
    {
        $overview = $this->selectedWorkspaceId
            ? $overviewAction->execute($this->selectedWorkspaceId)
            : new GoalOverviewDTO([], null, false, '0.00', 0, 0);

        $accounts = $this->selectedWorkspaceId
            ? Account::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        $archivedGoals = $this->selectedWorkspaceId
            ? Goal::query()
                ->where('workspace_id', $this->selectedWorkspaceId)
                ->where('is_active', false)
                ->withCount('contributions')
                ->latest('updated_at')
                ->get()
            : collect();

        return view('livewire.goals.goals-dashboard', [
            'overview' => $overview,
            'accounts' => $accounts,
            'archivedGoals' => $archivedGoals,
        ]);
    }
}
