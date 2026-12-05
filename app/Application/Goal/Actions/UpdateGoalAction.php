<?php

declare(strict_types=1);

namespace App\Application\Goal\Actions;

use App\Application\Goal\DTOs\UpdateGoalDTO;
use App\Domain\Goal\Enums\GoalStatus;
use App\Domain\Goal\Enums\GoalType;
use App\Domain\Goal\Exceptions\InvalidGoalTargetException;
use App\Domain\Goal\Services\GoalPacingCalculator;
use App\Models\Goal;
use DateTimeImmutable;

final class UpdateGoalAction
{
    public function __construct(
        private readonly GoalPacingCalculator $pacingCalculator = new GoalPacingCalculator,
    ) {}

    public function execute(UpdateGoalDTO $dto): Goal
    {
        /** @var Goal $goal */
        $goal = Goal::query()
            ->where('workspace_id', $dto->workspaceId)
            ->findOrFail($dto->goalId);

        $startDate = new DateTimeImmutable($dto->startDate ?? $goal->start_date->toDateString());
        $currentAmount = $this->toNumeric((string) $goal->current_amount);

        $targetAmount = '0.00000000';
        $monthlyTarget = '0.00000000';
        $plannedQuota = '0.00000000';
        $projectedDate = null;
        $targetDateObj = null;
        $status = $goal->status;

        if ($dto->type === GoalType::TargetAmount) {
            $targetAmount = $this->toNumeric($dto->targetAmount);
            if (bccomp($targetAmount, '0', 8) <= 0) {
                throw InvalidGoalTargetException::nonPositiveTarget();
            }

            if ($dto->targetDate === null) {
                throw new InvalidGoalTargetException('Las metas de ahorro requieren una fecha objetivo.');
            }

            $targetDateObj = new DateTimeImmutable($dto->targetDate);
            if ($targetDateObj <= $startDate) {
                throw InvalidGoalTargetException::pastTargetDate();
            }

            $pacing = $this->pacingCalculator->calculatePacing(
                targetAmount: $targetAmount,
                currentAmount: $currentAmount,
                startDate: $startDate,
                targetDate: $targetDateObj,
                currentDate: new DateTimeImmutable('today'),
            );

            $plannedQuota = $dto->plannedMonthlyQuota !== null && bccomp($this->toNumeric($dto->plannedMonthlyQuota), '0', 8) > 0
                ? $this->toNumeric($dto->plannedMonthlyQuota)
                : $pacing['required_monthly_quota'];

            if (bccomp($currentAmount, $targetAmount, 8) >= 0) {
                $status = GoalStatus::Completed;
                $projectedDate = (new DateTimeImmutable('today'))->format('Y-m-d');
            } else {
                $status = GoalStatus::Active;
                $recalcPacing = $this->pacingCalculator->calculatePacing(
                    targetAmount: $targetAmount,
                    currentAmount: $currentAmount,
                    startDate: $startDate,
                    targetDate: $targetDateObj,
                    currentDate: new DateTimeImmutable('today'),
                    monthlyContributionRate: $plannedQuota,
                );
                $projectedDate = $recalcPacing['projected_completion_date']->format('Y-m-d');
            }
        } elseif ($dto->type === GoalType::MonthlyRevenue) {
            $monthlyTarget = $this->toNumeric($dto->monthlyTarget);
            if (bccomp($monthlyTarget, '0', 8) <= 0) {
                throw InvalidGoalTargetException::nonPositiveTarget();
            }
            $status = GoalStatus::Active;
        }

        $goal->update([
            'name' => trim($dto->name),
            'type' => $dto->type,
            'status' => $status,
            'currency_code' => strtoupper(trim($dto->currencyCode)),
            'target_amount' => $targetAmount,
            'monthly_target' => $monthlyTarget,
            'planned_monthly_quota' => $plannedQuota,
            'start_date' => $startDate->format('Y-m-d'),
            'target_date' => $targetDateObj?->format('Y-m-d'),
            'projected_date' => $projectedDate,
            'notes' => $dto->notes !== null && trim($dto->notes) !== '' ? trim($dto->notes) : null,
        ]);

        return $goal->fresh() ?? $goal;
    }

    /**
     * @return numeric-string
     */
    private function toNumeric(mixed $value): string
    {
        return is_numeric($value) ? (string) $value : '0.00000000';
    }
}
