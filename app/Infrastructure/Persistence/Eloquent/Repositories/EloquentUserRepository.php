<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\User\Models\User as DomainUser;
use App\Models\Account;
use App\Models\BudgetBucket;
use App\Models\BudgetItem;
use App\Models\BudgetPeriod;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialTransaction;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\User as EloquentUser;
use App\Models\Workspace;
use App\Ports\Out\Persistence\UserRepositoryInterface;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?DomainUser
    {
        $user = EloquentUser::where('email', strtolower(trim($email)))->first();

        return $user ? $this->toDomain($user) : null;
    }

    public function findById(int|string $id): ?DomainUser
    {
        $user = EloquentUser::find($id);

        return $user ? $this->toDomain($user) : null;
    }

    public function create(string $email, string $name): DomainUser
    {
        $user = EloquentUser::create([
            'email' => strtolower(trim($email)),
            'name' => trim($name),
            'password' => null,
        ]);

        return $this->toDomain($user);
    }

    public function markEmailAsVerified(int|string $id): void
    {
        EloquentUser::where('id', $id)
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    public function emailExistsExceptUser(string $email, int|string $exceptUserId): bool
    {
        return EloquentUser::where('email', strtolower(trim($email)))
            ->where('id', '!=', $exceptUserId)
            ->exists();
    }

    public function updateProfile(int|string $id, string $name, string $email): DomainUser
    {
        $user = EloquentUser::findOrFail($id);
        $normalizedEmail = strtolower(trim($email));

        $attributes = [
            'name' => trim($name),
            'email' => $normalizedEmail,
        ];

        if ($user->email !== $normalizedEmail) {
            $attributes['email_verified_at'] = null;
        }

        $user->update($attributes);

        return $this->toDomain($user);
    }

    public function delete(int|string $id): void
    {
        DB::transaction(function () use ($id): void {
            $workspaceIds = Workspace::query()
                ->where('owner_id', $id)
                ->pluck('id');

            if ($workspaceIds->isNotEmpty()) {
                $txIds = FinancialTransaction::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->pluck('id');

                if ($txIds->isNotEmpty()) {
                    DebtPayment::query()
                        ->whereIn('financial_transaction_id', $txIds)
                        ->delete();
                }

                $debtIds = Debt::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->pluck('id');

                if ($debtIds->isNotEmpty()) {
                    DebtPayment::query()
                        ->whereIn('debt_id', $debtIds)
                        ->delete();
                }

                FinancialTransaction::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                GoalContribution::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                Goal::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                BudgetItem::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                BudgetBucket::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                BudgetPeriod::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                Debt::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                Account::query()
                    ->whereIn('workspace_id', $workspaceIds)
                    ->delete();

                Workspace::query()
                    ->whereIn('id', $workspaceIds)
                    ->delete();
            }

            EloquentUser::where('id', $id)->delete();
        });
    }

    private function toDomain(EloquentUser $model): DomainUser
    {
        return new DomainUser(
            id: $model->id,
            name: $model->name,
            email: $model->email,
            emailVerifiedAt: $model->email_verified_at
                ? DateTimeImmutable::createFromInterface($model->email_verified_at)
                : null,
            createdAt: $model->created_at
                ? DateTimeImmutable::createFromInterface($model->created_at)
                : null,
        );
    }
}
