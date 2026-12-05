<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Application\Budget\Actions\SaveBudgetBucketsAction;
use App\Domain\Budget\Enums\BucketKey;
use App\Models\BudgetBucket;
use InvalidArgumentException;

trait ManagesBudgetBuckets
{
    public bool $showBucketsModal = false;

    /**
     * @var array<int, array{id: int, key: string, name: string, allocation_percent: string, is_core: bool}>
     */
    public array $editableBuckets = [];

    public string $newBucketName = '';

    public string $newBucketPercent = '0';

    public ?string $bucketsError = null;

    public function openBucketsModal(): void
    {
        if (! $this->selectedWorkspaceId || ! $this->selectedPeriodId) {
            return;
        }

        $this->bucketsError = null;
        $this->newBucketName = '';
        $this->newBucketPercent = '0';
        $this->loadEditableBuckets();
        $this->showBucketsModal = true;
    }

    public function saveBuckets(SaveBudgetBucketsAction $action): void
    {
        if (! $this->selectedWorkspaceId || ! $this->selectedPeriodId) {
            return;
        }

        $this->bucketsError = null;

        $this->validate([
            'editableBuckets.*.name' => 'required|string|max:80',
            'editableBuckets.*.allocation_percent' => 'required|numeric|min:0|max:100',
            'newBucketName' => 'nullable|string|max:80',
            'newBucketPercent' => 'nullable|numeric|min:0|max:100',
        ], [
            'editableBuckets.*.name.required' => 'Cada grupo debe tener un nombre.',
            'editableBuckets.*.allocation_percent.min' => 'El porcentaje debe ser entre 0 y 100.',
            'editableBuckets.*.allocation_percent.max' => 'El porcentaje debe ser entre 0 y 100.',
        ]);

        try {
            $payload = [];
            foreach ($this->editableBuckets as $id => $row) {
                $payload[(int) $id] = [
                    'name' => $row['name'],
                    'allocation_percent' => $row['allocation_percent'],
                ];
            }

            $action->execute(
                workspaceId: $this->selectedWorkspaceId,
                budgetPeriodId: $this->selectedPeriodId,
                bucketsData: $payload,
                newBucketName: $this->newBucketName,
                newBucketPercent: $this->newBucketPercent,
            );

            $this->showBucketsModal = false;
            $this->newBucketName = '';
            $this->newBucketPercent = '0';
            $this->feedbackMessage = 'Grupos de gasto y porcentajes actualizados.';
            $this->dispatch('budget-item-updated');
        } catch (InvalidArgumentException $e) {
            $this->bucketsError = $e->getMessage();
        }
    }

    public function deleteCustomBucket(int $bucketId, SaveBudgetBucketsAction $action): void
    {
        if (! $this->selectedWorkspaceId || ! $this->selectedPeriodId) {
            return;
        }

        $this->bucketsError = null;

        try {
            $action->deleteCustomBucket($this->selectedWorkspaceId, $this->selectedPeriodId, $bucketId);
            $this->loadEditableBuckets();
            $this->feedbackMessage = 'Grupo personalizado eliminado.';
            $this->dispatch('budget-item-updated');
        } catch (InvalidArgumentException $e) {
            $this->bucketsError = $e->getMessage();
        }
    }

    private function loadEditableBuckets(): void
    {
        $coreKeys = array_map(static fn (BucketKey $k): string => $k->value, BucketKey::cases());

        $buckets = BudgetBucket::query()
            ->where('workspace_id', $this->selectedWorkspaceId)
            ->where('budget_period_id', $this->selectedPeriodId)
            ->orderBy('priority')
            ->get();

        $this->editableBuckets = [];
        foreach ($buckets as $bucket) {
            $this->editableBuckets[$bucket->id] = [
                'id' => $bucket->id,
                'key' => $bucket->key,
                'name' => $bucket->name,
                'allocation_percent' => number_format((float) $bucket->allocation_percent, 2, '.', ''),
                'is_core' => in_array($bucket->key, $coreKeys, true),
            ];
        }
    }
}
