<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Budget\Actions\EnsureCurrentBudgetPeriodAction;
use App\Models\BudgetPeriod;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class RolloverMonthlyBudgetCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'budget:rollover-month {--workspace= : Target workspace ID} {--date= : Optional target date (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically initialize the current month budget sheet on the 1st of each month';

    public function handle(EnsureCurrentBudgetPeriodAction $ensurePeriodAction): int
    {
        $dateOption = $this->option('date');
        $referenceDate = is_string($dateOption) && $dateOption !== ''
            ? CarbonImmutable::parse($dateOption)
            : CarbonImmutable::now();

        $targetStart = $referenceDate->startOfMonth()->format('Y-m-d');

        $workspaceOption = $this->option('workspace');
        $workspacesQuery = Workspace::query()->orderBy('id');
        if ($workspaceOption !== null && is_numeric($workspaceOption)) {
            $workspacesQuery->where('id', (int) $workspaceOption);
        }

        $workspaces = $workspacesQuery->get();

        if ($workspaces->isEmpty()) {
            $this->info('No se encontraron carteras para iniciar el nuevo período mensual.');

            return self::SUCCESS;
        }

        $createdCount = 0;

        foreach ($workspaces as $workspace) {
            $alreadyExists = BudgetPeriod::query()
                ->where('workspace_id', $workspace->id)
                ->whereDate('period_start', $targetStart)
                ->exists();

            $ensurePeriodAction->execute($workspace->id, $referenceDate);

            if ($alreadyExists) {
                $this->line("Cartera {$workspace->name} (ID {$workspace->id}): la hoja {$targetStart} ya estaba iniciada.");
            } else {
                $createdCount++;
                $this->info("Cartera {$workspace->name} (ID {$workspace->id}): hoja {$targetStart} iniciada automáticamente.");
            }
        }

        $this->info("Proceso completado. Hojas nuevas creadas: {$createdCount}.");

        return self::SUCCESS;
    }
}
