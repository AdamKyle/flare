<?php

namespace App\Console\Commands;

use App\Game\Automation\Values\AutomationType;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestStatus;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Helper\ProgressBar;
use Throwable;

class CleanHistoricalSystemLogs extends Command
{
    // delve_logs must remain because delve telemetry, monitoring and guide quest requirements read them, while kingdom_logs retains its dedicated seven-day command.
    /**
     * The console signature; protected because the parent Command declares it.
     *
     * @var string
     */
    protected $signature = 'clean:historical-system-logs
                            {--dry-run : Count eligible records without deleting them}
                            {--batch-size=500 : Maximum records per deletion batch}';

    /**
     * The console description; protected because the parent Command declares it.
     *
     * @var string
     */
    protected $description = 'Remove eligible historical operational logs older than 30 days.';

    /**
     * Count or delete the historical operational logs older than 30 days.
     *
     * @return int
     */
    public function handle(): int
    {
        $batchSize = filter_var($this->option('batch-size'), FILTER_VALIDATE_INT);

        if ($batchSize === false || $batchSize < 1) {
            $this->error('The batch size must be a positive integer.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays(30);
        $dryRun = (bool) $this->option('dry-run');

        $this->line('Cutoff: '.$cutoff->toDateTimeString());
        $this->line('Mode: '.($dryRun ? 'DRY RUN' : 'DELETE'));

        if (! $dryRun) {
            $this->line('Batch size: '.$batchSize);
        }

        try {
            $counts = $dryRun
                ? $this->eligibleCounts($cutoff)
                : $this->deleteEligibleRecords($cutoff, $batchSize);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Historical system log cleanup failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        foreach ($counts as $table => $count) {
            $this->line($table.': '.$count);
        }

        $this->line('Total: '.array_sum($counts));

        return self::SUCCESS;
    }

    /**
     * Count the eligible records in each cleaned table.
     *
     * @param CarbonInterface $cutoff
     * @return array
     */
    private function eligibleCounts(CarbonInterface $cutoff): array
    {
        return [
            'failed_jobs' => $this->failedJobsQuery($cutoff)->count(),
            'batch_craftings' => $this->batchCraftingsQuery($cutoff)->count(),
            'character_battle_reward_requests' => $this->rewardRequestsQuery($cutoff)->count(),
            'monitored_system_error_occurrences' => $this->errorOccurrencesQuery($cutoff)->count(),
            'exploration_warnings' => $this->explorationWarningsQuery($cutoff)->count(),
            'faction_loyalty_automation_logs' => $this->factionLoyaltyAutomationLogsQuery($cutoff)->count(),
        ];
    }

    /**
     * Delete the eligible records in each cleaned table and return the deleted counts.
     *
     * @param CarbonInterface $cutoff
     * @param int $batchSize
     * @return array
     */
    private function deleteEligibleRecords(CarbonInterface $cutoff, int $batchSize): array
    {
        $eligibleCounts = $this->eligibleCounts($cutoff);

        return [
            'failed_jobs' => $this->deleteWithProgress(
                'failed_jobs',
                $eligibleCounts['failed_jobs'],
                fn (ProgressBar $progressBar): int => $this->deleteSimpleBatches(
                    $this->failedJobsQuery($cutoff),
                    'failed_jobs',
                    $batchSize,
                    $progressBar,
                ),
            ),
            'batch_craftings' => $this->deleteWithProgress(
                'batch_craftings',
                $eligibleCounts['batch_craftings'],
                fn (ProgressBar $progressBar): int => $this->deleteSimpleBatches(
                    $this->batchCraftingsQuery($cutoff),
                    'batch_craftings',
                    $batchSize,
                    $progressBar,
                ),
            ),
            'character_battle_reward_requests' => $this->deleteWithProgress(
                'character_battle_reward_requests',
                $eligibleCounts['character_battle_reward_requests'],
                fn (ProgressBar $progressBar): int => $this->deleteRewardRequestBatches(
                    $cutoff,
                    $batchSize,
                    $progressBar,
                ),
            ),
            'monitored_system_error_occurrences' => $this->deleteWithProgress(
                'monitored_system_error_occurrences',
                $eligibleCounts['monitored_system_error_occurrences'],
                fn (ProgressBar $progressBar): int => $this->deleteSimpleBatches(
                    $this->errorOccurrencesQuery($cutoff),
                    'monitored_system_error_occurrences',
                    $batchSize,
                    $progressBar,
                ),
            ),
            'exploration_warnings' => $this->deleteWithProgress(
                'exploration_warnings',
                $eligibleCounts['exploration_warnings'],
                fn (ProgressBar $progressBar): int => $this->deleteSimpleBatches(
                    $this->explorationWarningsQuery($cutoff),
                    'exploration_warnings',
                    $batchSize,
                    $progressBar,
                ),
            ),
            'faction_loyalty_automation_logs' => $this->deleteWithProgress(
                'faction_loyalty_automation_logs',
                $eligibleCounts['faction_loyalty_automation_logs'],
                fn (ProgressBar $progressBar): int => $this->deleteSimpleBatches(
                    $this->factionLoyaltyAutomationLogsQuery($cutoff),
                    'faction_loyalty_automation_logs',
                    $batchSize,
                    $progressBar,
                ),
            ),
        ];
    }

    /**
     * Query the failed jobs that failed before the cutoff.
     *
     * @param CarbonInterface $cutoff
     * @return Builder
     */
    private function failedJobsQuery(CarbonInterface $cutoff): Builder
    {
        return DB::table('failed_jobs')->where('failed_at', '<', $cutoff);
    }

    /**
     * Query the batch craftings that completed or were cancelled before the cutoff.
     *
     * @param CarbonInterface $cutoff
     * @return Builder
     */
    private function batchCraftingsQuery(CarbonInterface $cutoff): Builder
    {
        return DB::table('batch_craftings')
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereNotNull('completed_at')->where('completed_at', '<', $cutoff)
                    ->orWhere(function (Builder $cancelled) use ($cutoff): void {
                        $cancelled->whereNotNull('cancelled_at')->where('cancelled_at', '<', $cutoff);
                    });
            })
            ->where(function (Builder $query): void {
                $query->whereNotNull('completed_at')->orWhereNotNull('cancelled_at');
            });
    }

    /**
     * Query the completed or failed battle reward requests finished before the cutoff.
     *
     * @param CarbonInterface $cutoff
     * @return Builder
     */
    private function rewardRequestsQuery(CarbonInterface $cutoff): Builder
    {
        return DB::table('character_battle_reward_requests')
            ->whereIn('status', [
                BattleRewardRequestStatus::COMPLETED->value,
                BattleRewardRequestStatus::FAILED->value,
            ])
            ->whereNotNull('completed_at')
            ->where('completed_at', '<', $cutoff);
    }

    /**
     * Query the monitored system error occurrences that happened before the cutoff.
     *
     * @param CarbonInterface $cutoff
     * @return Builder
     */
    private function errorOccurrencesQuery(CarbonInterface $cutoff): Builder
    {
        return DB::table('monitored_system_error_occurrences')
            ->whereNotNull('occurred_at')
            ->where('occurred_at', '<', $cutoff);
    }

    /**
     * Query the dismissed exploration warnings created before the cutoff whose exploration is not running.
     *
     * @param CarbonInterface $cutoff
     * @return Builder
     */
    private function explorationWarningsQuery(CarbonInterface $cutoff): Builder
    {
        return DB::table('exploration_warnings')
            ->leftJoin('exploration_logs', 'exploration_logs.id', '=', 'exploration_warnings.exploration_log_id')
            ->whereNotNull('exploration_warnings.dismissed_at')
            ->where('exploration_warnings.created_at', '<', $cutoff)
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('character_automations')
                    ->whereColumn('character_automations.id', 'exploration_logs.character_automation_id')
                    ->where('character_automations.type', AutomationType::EXPLORING)
                    ->where('character_automations.completed_at', '>', now());
            })
            ->select('exploration_warnings.id');
    }

    /**
     * Query the logs of faction loyalty automations completed before the cutoff that are not running.
     *
     * @param CarbonInterface $cutoff
     * @return Builder
     */
    private function factionLoyaltyAutomationLogsQuery(CarbonInterface $cutoff): Builder
    {
        return DB::table('faction_loyalty_automation_logs')
            ->join(
                'faction_loyalty_automations',
                'faction_loyalty_automations.id',
                '=',
                'faction_loyalty_automation_logs.faction_loyalty_automation_id',
            )
            ->whereNotNull('faction_loyalty_automations.completed_at')
            ->where('faction_loyalty_automations.completed_at', '<', $cutoff)
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('character_automations')
                    ->whereColumn(
                        'character_automations.id',
                        'faction_loyalty_automations.character_automation_id',
                    )
                    ->where('character_automations.type', AutomationType::FACTION_LOYALTY)
                    ->where('character_automations.completed_at', '>', now());
            })
            ->select('faction_loyalty_automation_logs.id');
    }

    /**
     * Run one table's deletion behind a progress bar and return the deleted count.
     *
     * @param string $table
     * @param int $eligibleCount
     * @param Closure $delete
     * @return int
     */
    private function deleteWithProgress(string $table, int $eligibleCount, Closure $delete): int
    {
        $this->line($table);
        $progressBar = $this->output->createProgressBar($eligibleCount);
        $progressBar->start();
        $deleted = $delete($progressBar);
        $progressBar->finish();
        $this->newLine();

        return $deleted;
    }

    /**
     * Delete the query's records from the table in batches and return the deleted count.
     *
     * @param Builder $query
     * @param string $table
     * @param int $batchSize
     * @param ProgressBar $progressBar
     * @return int
     */
    private function deleteSimpleBatches(
        Builder $query,
        string $table,
        int $batchSize,
        ProgressBar $progressBar,
    ): int {
        $deleted = 0;
        $ids = $this->nextBatchIds($query, $table, $batchSize);

        while ($ids->isNotEmpty()) {
            $deletedInBatch = DB::table($table)->whereIn('id', $ids)->delete();
            $deleted += $deletedInBatch;
            $progressBar->advance($deletedInBatch);

            $ids = $this->nextBatchIds($query, $table, $batchSize);
        }

        return $deleted;
    }

    /**
     * Delete eligible battle reward requests with their messages and steps in batches and return the deleted count.
     *
     * @param CarbonInterface $cutoff
     * @param int $batchSize
     * @param ProgressBar $progressBar
     * @return int
     */
    private function deleteRewardRequestBatches(
        CarbonInterface $cutoff,
        int $batchSize,
        ProgressBar $progressBar,
    ): int {
        $deleted = 0;
        $ids = $this->nextBatchIds($this->rewardRequestsQuery($cutoff), 'character_battle_reward_requests', $batchSize);

        while ($ids->isNotEmpty()) {
            $deletedInBatch = DB::transaction(function () use ($ids): int {
                DB::table('character_battle_reward_request_messages')
                    ->whereIn('character_battle_reward_request_id', $ids)
                    ->delete();
                DB::table('character_battle_reward_request_steps')
                    ->whereIn('character_battle_reward_request_id', $ids)
                    ->delete();

                return DB::table('character_battle_reward_requests')->whereIn('id', $ids)->delete();
            });
            $deleted += $deletedInBatch;
            $progressBar->advance($deletedInBatch);

            $ids = $this->nextBatchIds($this->rewardRequestsQuery($cutoff), 'character_battle_reward_requests', $batchSize);
        }

        return $deleted;
    }

    /**
     * Fetch the ids of the next batch of the query's records, lowest id first.
     *
     * @param Builder $query
     * @param string $table
     * @param int $batchSize
     * @return Collection
     */
    private function nextBatchIds(Builder $query, string $table, int $batchSize): Collection
    {
        return (clone $query)->orderBy($table.'.id')->limit($batchSize)->pluck('id');
    }
}
