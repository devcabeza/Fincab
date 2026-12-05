<?php

declare(strict_types=1);

namespace App\Application\Budget\Actions;

use App\Domain\Budget\Enums\BucketKey;
use App\Models\BudgetBucket;
use App\Models\BudgetPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class SaveBudgetBucketsAction
{
    /**
     * @param  array<int, array{name: string, allocation_percent: string|int|float}>  $bucketsData
     */
    public function execute(
        int $workspaceId,
        int $budgetPeriodId,
        array $bucketsData,
        ?string $newBucketName = null,
        string|int|float|null $newBucketPercent = null,
    ): void {
        DB::transaction(function () use ($workspaceId, $budgetPeriodId, $bucketsData, $newBucketName, $newBucketPercent): void {
            /** @var BudgetPeriod $period */
            $period = BudgetPeriod::query()
                ->where('workspace_id', $workspaceId)
                ->findOrFail($budgetPeriodId);

            foreach ($bucketsData as $bucketId => $payload) {
                $bucket = BudgetBucket::query()
                    ->where('workspace_id', $workspaceId)
                    ->where('budget_period_id', $period->id)
                    ->find($bucketId);

                if ($bucket === null) {
                    continue;
                }

                $name = trim($payload['name']);
                if ($name === '') {
                    throw new InvalidArgumentException('El nombre del grupo de gasto no puede estar vacío.');
                }

                $rawPercent = is_numeric($payload['allocation_percent']) ? (float) $payload['allocation_percent'] : 0.0;
                $clamped = max(0.0, min(100.0, $rawPercent));

                $bucket->update([
                    'name' => $name,
                    'allocation_percent' => number_format($clamped, 2, '.', ''),
                ]);
            }

            $trimmedNewName = trim((string) $newBucketName);
            if ($trimmedNewName !== '') {
                $baseKey = Str::slug($trimmedNewName, '_');
                if ($baseKey === '') {
                    $baseKey = 'custom_group';
                }

                $candidateKey = $baseKey;
                $suffix = 2;
                while (BudgetBucket::query()->where('budget_period_id', $period->id)->where('key', $candidateKey)->exists()) {
                    $candidateKey = $baseKey.'_'.$suffix;
                    $suffix++;
                }

                $maxPriority = (int) (BudgetBucket::query()
                    ->where('budget_period_id', $period->id)
                    ->max('priority') ?? 0);

                $rawNewPct = is_numeric($newBucketPercent) ? (float) $newBucketPercent : 0.0;
                $clampedNewPct = max(0.0, min(100.0, $rawNewPct));

                BudgetBucket::query()->create([
                    'workspace_id' => $workspaceId,
                    'budget_period_id' => $period->id,
                    'key' => $candidateKey,
                    'name' => $trimmedNewName,
                    'allocation_percent' => number_format($clampedNewPct, 2, '.', ''),
                    'priority' => $maxPriority + 1,
                ]);
            }
        });
    }

    public function deleteCustomBucket(int $workspaceId, int $budgetPeriodId, int $bucketId): void
    {
        $bucket = BudgetBucket::query()
            ->where('workspace_id', $workspaceId)
            ->where('budget_period_id', $budgetPeriodId)
            ->findOrFail($bucketId);

        $coreKeys = array_map(static fn (BucketKey $k): string => $k->value, BucketKey::cases());
        if (in_array($bucket->key, $coreKeys, true)) {
            throw new InvalidArgumentException('Los grupos principales de la cascada no se pueden eliminar.');
        }

        if ($bucket->items()->exists()) {
            throw new InvalidArgumentException('No puedes eliminar un grupo que tiene partidas asociadas en este mes.');
        }

        $bucket->delete();
    }
}
