<?php

declare(strict_types=1);

namespace App\Application\Budget\Actions;

use App\Application\Budget\DTOs\CalculateBudgetWaterfallDTO;
use App\Application\Budget\DTOs\CloneBudgetPeriodDTO;
use App\Domain\Budget\Enums\BucketKey;
use App\Domain\Budget\Exceptions\BudgetPeriodAlreadyExistsException;
use App\Models\BudgetBucket;
use App\Models\BudgetPeriod;
use App\Models\Debt;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

final class EnsureCurrentBudgetPeriodAction
{
    public function __construct(
        private readonly CloneBudgetPeriodAction $clonePeriodAction = new CloneBudgetPeriodAction,
        private readonly CalculateBudgetWaterfallAction $waterfallAction = new CalculateBudgetWaterfallAction,
    ) {}

    public function execute(int $workspaceId, ?DateTimeInterface $referenceDate = null): BudgetPeriod
    {
        $targetPeriodStart = CarbonImmutable::instance($referenceDate ?? now())
            ->startOfMonth()
            ->format('Y-m-d');

        return DB::transaction(function () use ($workspaceId, $targetPeriodStart): BudgetPeriod {
            /** @var BudgetPeriod|null $existing */
            $existing = BudgetPeriod::query()
                ->where('workspace_id', $workspaceId)
                ->whereDate('period_start', $targetPeriodStart)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            /** @var BudgetPeriod|null $previous */
            $previous = BudgetPeriod::query()
                ->where('workspace_id', $workspaceId)
                ->whereDate('period_start', '<', $targetPeriodStart)
                ->latest('period_start')
                ->first();

            if ($previous !== null) {
                try {
                    $rolledPeriod = $this->clonePeriodAction->execute(new CloneBudgetPeriodDTO(
                        sourcePeriodId: $previous->id,
                        targetPeriodStart: $targetPeriodStart,
                    ));

                    $hasActiveDebts = Debt::query()
                        ->where('workspace_id', $workspaceId)
                        ->where('is_active', true)
                        ->where('current_balance', '>', 0)
                        ->where('minimum_payment', '>', 0)
                        ->exists();

                    if ($hasActiveDebts) {
                        $this->waterfallAction->execute(new CalculateBudgetWaterfallDTO(
                            budgetPeriodId: $rolledPeriod->id,
                        ));
                    }

                    return $rolledPeriod->refresh();
                } catch (BudgetPeriodAlreadyExistsException) {
                    /** @var BudgetPeriod $concurrent */
                    $concurrent = BudgetPeriod::query()
                        ->where('workspace_id', $workspaceId)
                        ->whereDate('period_start', $targetPeriodStart)
                        ->firstOrFail();

                    return $concurrent;
                }
            }

            /** @var Workspace $workspace */
            $workspace = Workspace::query()->findOrFail($workspaceId);

            /** @var BudgetPeriod $newPeriod */
            $newPeriod = BudgetPeriod::query()->create([
                'workspace_id' => $workspaceId,
                'period_start' => $targetPeriodStart,
                'base_currency' => $workspace->base_currency ?: 'USD',
                'debt_strategy' => 'avalanche',
            ]);

            $defaultBuckets = [
                ['key' => BucketKey::Essentials->value, 'name' => 'Gastos Esenciales', 'allocation_percent' => '15.00', 'priority' => 1],
                ['key' => BucketKey::Debts->value, 'name' => 'Obligaciones y Deudas', 'allocation_percent' => '0.00', 'priority' => 2],
                ['key' => BucketKey::Priorities->value, 'name' => 'Prioridades del Mes', 'allocation_percent' => '60.00', 'priority' => 3],
                ['key' => BucketKey::DigitalInvestments->value, 'name' => 'Gastos de Side Projects', 'allocation_percent' => '15.00', 'priority' => 4],
                ['key' => BucketKey::Discretionary->value, 'name' => 'Gastos Innecesarios / Entretenimiento', 'allocation_percent' => '10.00', 'priority' => 5],
            ];

            foreach ($defaultBuckets as $bucket) {
                BudgetBucket::query()->create([
                    'workspace_id' => $workspaceId,
                    'budget_period_id' => $newPeriod->id,
                    'key' => $bucket['key'],
                    'name' => $bucket['name'],
                    'allocation_percent' => $bucket['allocation_percent'],
                    'priority' => $bucket['priority'],
                ]);
            }

            return $newPeriod->refresh();
        });
    }
}
