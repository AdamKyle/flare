<?php

namespace App\Game\Automation\BatchCrafting\Services;

use App\Admin\Events\BatchCraftingMonitoringUpdated;
use App\Admin\Services\MonitoredBugReportService;
use App\Flare\Models\BatchCrafting;
use App\Flare\Models\Character;
use App\Game\Automation\BatchCrafting\Enums\BatchCraftingActionStatus;
use App\Game\Automation\BatchCrafting\Enums\BatchCraftingDisposition;
use App\Game\Automation\BatchCrafting\Enums\BatchCraftingEndReason;
use App\Game\Automation\BatchCrafting\Enums\BatchCraftingStatus;
use App\Game\Automation\BatchCrafting\Enums\BatchCraftingType;
use App\Game\Automation\BatchCrafting\Events\BatchCraftingStatusUpdated;
use App\Game\Automation\BatchCrafting\Factories\BatchCraftingOrchestratorFactory;
use App\Game\Automation\BatchCrafting\Jobs\BatchCraftingJob;
use App\Game\Automation\BatchCrafting\Services\Setup\BatchCraftingSetupResolver;
use App\Game\Automation\BatchCrafting\Values\BatchCraftingOperationResult;
use App\Game\Automation\Events\AutomationLogUpdate;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Messages\Handlers\ServerMessageHandler;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class BatchCraftingAutomationService
{
    use ResponseBuilder;

    /**
     * @param BatchCraftingSetupResolver $setupResolver
     * @param BatchCraftingModeService $batchCraftingModeService
     * @param BatchCraftingOrchestratorFactory $orchestratorFactory
     * @param ServerMessageHandler $serverMessageHandler
     * @param MonitoredBugReportService $monitoredBugReportService
     * @param BatchCraftingStatusService $batchCraftingStatusService
     */
    public function __construct(
        private readonly BatchCraftingSetupResolver $setupResolver,
        private readonly BatchCraftingModeService $batchCraftingModeService,
        private readonly BatchCraftingOrchestratorFactory $orchestratorFactory,
        private readonly ServerMessageHandler $serverMessageHandler,
        private readonly MonitoredBugReportService $monitoredBugReportService,
        private readonly BatchCraftingStatusService $batchCraftingStatusService,
    ) {}

    /**
     * Build the preview result for the validated Batch Crafting request, for modes that support a preview.
     *
     * @param Character $character
     * @param array $validated
     * @return array
     */
    public function preview(Character $character, array $validated): array
    {
        $type = BatchCraftingType::from($validated['batch_type']);
        $preview = $this->setupResolver->resolve($type)->preview($character, $validated);

        if (is_null($preview)) {
            return $this->errorResult('A preview is not available for this craft mode.');
        }

        return $this->successResult($preview);
    }

    /**
     * Start a new Batch Crafting run for the character using the validated request.
     *
     * @param Character $character
     * @param array $validated
     * @return array
     */
    public function start(Character $character, array $validated): array
    {
        if (! is_null($this->currentRunningBatchCrafting($character))) {
            return $this->errorResult('You already have a Batch Crafting run in progress.');
        }

        if ($character->isFactionLoyaltyAutomationRunning()) {
            return $this->errorResult('You cannot start Batch Crafting while Faction Loyalty automation is running.');
        }

        if ($character->is_dead) {
            return $this->errorResult('You cannot start Batch Crafting while dead.');
        }

        $type = BatchCraftingType::from($validated['batch_type']);
        $resolved = $this->setupResolver->resolve($type)->resolveStart($character, $validated);

        if (! empty($resolved['blockers'])) {
            return $this->errorResult($resolved['blockers'][0]);
        }

        $scheduledFor = now()->addMinute();

        $batchCrafting = BatchCrafting::create([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'batch_type' => $validated['batch_type'],
            'disposition' => $validated['disposition'],
            'started_at' => now(),
            'ends_at' => now()->addHours(8),
            'status' => BatchCraftingStatus::RUNNING->value,
            'progress' => $this->initialProgress($resolved['progress'], $scheduledFor),
        ]);

        $scheduledMessage = $this->startScheduledMessage();

        $this->serverMessageHandler->sendBasicMessage($character->user, $scheduledMessage);
        event(new AutomationLogUpdate($character->user_id, $scheduledMessage));
        $this->broadcastStatus($character);
        event(new UpdateCharacterStatus($character));
        event(new BatchCraftingMonitoringUpdated($character->id));

        BatchCraftingJob::dispatch($batchCrafting->id)->delay($scheduledFor);

        return $this->successResult([
            'message' => 'Batch crafting has started.',
            'batch_crafting_id' => $batchCrafting->id,
        ]);
    }

    /**
     * Add the scheduled time and zeroed run totals to the resolved start progress.
     *
     * @param array $progress
     * @param Carbon $scheduledFor
     * @return array
     */
    private function initialProgress(array $progress, Carbon $scheduledFor): array
    {
        return array_merge($progress, [
            'scheduled_for' => $scheduledFor->toJSON(),
            'processing_started_at' => null,
            'gold_spent_total' => 0,
            'gold_gained_total' => 0,
            'gold_dust_spent_total' => 0,
            'shards_spent_total' => 0,
            'copper_coins_spent_total' => 0,
            'disenchanted_count' => 0,
            'used_count' => 0,
            'chart_points' => [],
        ]);
    }

    /**
     * Cancel the character's currently running Batch Crafting run.
     *
     * @param Character $character
     * @return array
     */
    public function cancel(Character $character): array
    {
        $batchCrafting = $this->currentRunningBatchCrafting($character);

        if (is_null($batchCrafting)) {
            return $this->errorResult('There is no Batch Crafting run to cancel.');
        }

        $this->completeBatch($batchCrafting, BatchCraftingEndReason::CANCELLED);

        return $this->successResult(['message' => 'Batch crafting has been cancelled.']);
    }

    /**
     * Dismiss the character's finished Batch Crafting panel.
     *
     * @param Character $character
     * @return array
     */
    public function dismiss(Character $character): array
    {
        $batchCrafting = $this->currentVisibleBatchCrafting($character);

        if (is_null($batchCrafting) || $batchCrafting->isRunning()) {
            return $this->errorResult('There is no finished Batch Crafting run to dismiss.');
        }

        $batchCrafting->update(['panel_dismissed_at' => now()]);

        $this->broadcastStatus($character);
        event(new BatchCraftingMonitoringUpdated($character->id));

        return $this->successResult(['message' => 'Batch crafting panel dismissed.']);
    }

    /**
     * Record that the character has acknowledged the Batch Crafting introduction.
     *
     * @param Character $character
     * @return array
     */
    public function acknowledgeInfo(Character $character): array
    {
        BatchCrafting::updateOrCreate(
            [
                'character_id' => $character->id,
                'status' => BatchCraftingStatus::INFO->value,
            ],
            [
                'user_id' => $character->user_id,
                'batch_type' => BatchCraftingType::CRAFT->value,
                'disposition' => BatchCraftingDisposition::KEEP->value,
                'info_acknowledged' => true,
                'completed_at' => now(),
                'panel_dismissed_at' => now(),
            ]
        );

        return $this->successResult(['message' => 'Batch crafting information acknowledged.']);
    }

    /**
     * Return the character's current visible Batch Crafting panel status.
     *
     * @param Character $character
     * @return array
     */
    public function status(Character $character): array
    {
        return $this->successResult($this->batchCraftingStatusService->build($character));
    }

    /**
     * Complete the character's running Batch Crafting run because the character died.
     *
     * @param Character $character
     * @return void
     */
    public function completeForDeath(Character $character): void
    {
        $batchCrafting = $this->currentRunningBatchCrafting($character);

        if (is_null($batchCrafting)) {
            return;
        }

        $this->completeBatch($batchCrafting, BatchCraftingEndReason::DIED);
    }

    /**
     * Process the active run's current execution window and return when a recurring mode's next window starts.
     *
     * @param BatchCrafting $batchCrafting
     * @return Carbon|null
     */
    public function process(BatchCrafting $batchCrafting): ?Carbon
    {
        $batchCrafting = $batchCrafting->fresh();

        if (is_null($batchCrafting) || ! $batchCrafting->isRunning()) {
            return null;
        }

        $type = BatchCraftingType::from($batchCrafting->batch_type);
        $modeValue = $type->modeFromProgress($batchCrafting->progress);

        $this->beginProcessingWindow($batchCrafting);

        $windowSize = $this->batchCraftingModeService->executionWindowSize($type, $modeValue);
        $operations = 0;

        while (is_null($windowSize) || $operations < $windowSize) {
            $stillRunning = $this->processNextAttempt($batchCrafting);
            $operations++;

            if (! $stillRunning) {
                return null;
            }
        }

        return $this->scheduleNextWindow($batchCrafting);
    }

    /**
     * Persist and broadcast the processing state at the start of an execution window.
     *
     * @param BatchCrafting $batchCrafting
     * @return void
     */
    private function beginProcessingWindow(BatchCrafting $batchCrafting): void
    {
        $progress = $batchCrafting->progress;
        $isFirstWindow = is_null($progress['processing_started_at']);
        $isResumingFromWait = ! $isFirstWindow && ! is_null($progress['next_attempt_at'] ?? null);

        if (! $isFirstWindow && ! $isResumingFromWait) {
            return;
        }

        if ($isFirstWindow) {
            $progress['processing_started_at'] = now()->toJSON();
        }

        $progress['next_attempt_at'] = null;
        $batchCrafting->update(['progress' => $progress]);
        $batchCrafting->refresh();

        $this->broadcastStatus($batchCrafting->character);
        event(new BatchCraftingMonitoringUpdated($batchCrafting->character_id));
    }

    /**
     * Persist the recurring waiting state and broadcast it, returning the next execution time.
     *
     * @param BatchCrafting $batchCrafting
     * @return Carbon|null
     */
    private function scheduleNextWindow(BatchCrafting $batchCrafting): ?Carbon
    {
        $batchCrafting = $batchCrafting->fresh();

        if (is_null($batchCrafting) || ! $batchCrafting->isRunning()) {
            return null;
        }

        $nextAttemptAt = now()->addMinute();
        $progress = $batchCrafting->progress;
        $progress['next_attempt_at'] = $nextAttemptAt->toJSON();
        $batchCrafting->update(['progress' => $progress]);
        $batchCrafting->refresh();

        $this->broadcastStatus($batchCrafting->character);
        event(new BatchCraftingMonitoringUpdated($batchCrafting->character_id));

        return $nextAttemptAt;
    }

    /**
     * Run one Batch Crafting attempt against the freshly reloaded run, observing external cancellation.
     *
     * @param BatchCrafting $batchCrafting
     * @return bool
     */
    private function processNextAttempt(BatchCrafting $batchCrafting): bool
    {
        $batchCrafting = $batchCrafting->fresh();

        if (is_null($batchCrafting) || ! $batchCrafting->isRunning()) {
            return false;
        }

        $character = $batchCrafting->character;

        if ($character->is_dead) {
            $this->completeBatch($batchCrafting, BatchCraftingEndReason::DIED);

            return false;
        }

        if (now()->greaterThanOrEqualTo($batchCrafting->ends_at)) {
            $this->completeBatch($batchCrafting, BatchCraftingEndReason::COMPLETED_DURATION);

            return false;
        }

        try {
            $type = BatchCraftingType::from($batchCrafting->batch_type);
            $orchestrator = $this->orchestratorFactory->make($type);
            $result = $orchestrator->orchestrate($batchCrafting, $character);
        } catch (Throwable $throwable) {
            $this->reportOperationFailure($batchCrafting, $throwable);
            $this->completeBatch($batchCrafting, BatchCraftingEndReason::FAILED);

            return false;
        }

        return $this->applyOperationResult($batchCrafting, $result);
    }

    /**
     * Log and report an unexpected Batch Crafting operation failure.
     *
     * @param BatchCrafting $batchCrafting
     * @param Throwable $throwable
     * @return void
     */
    private function reportOperationFailure(BatchCrafting $batchCrafting, Throwable $throwable): void
    {
        $context = [
            'batch_crafting_id' => $batchCrafting->id,
            'character_id' => $batchCrafting->character_id,
            'batch_type' => $batchCrafting->batch_type,
            'progress' => $batchCrafting->progress,
            'exception' => $throwable,
        ];

        Log::error('Batch Crafting operation failed.', $context);

        $this->monitoredBugReportService->reportError(
            'batch-crafting',
            $throwable->getMessage(),
            [
                'batch_crafting_id' => $batchCrafting->id,
                'batch_type' => $batchCrafting->batch_type,
                'progress' => $batchCrafting->progress,
            ],
            $throwable::class,
            $batchCrafting->character_id,
        );
    }

    /**
     * Apply the result of one Batch Crafting attempt to the running batch.
     *
     * @param BatchCrafting $batchCrafting
     * @param BatchCraftingOperationResult $result
     * @return bool
     */
    private function applyOperationResult(BatchCrafting $batchCrafting, BatchCraftingOperationResult $result): bool
    {
        $actionStatus = $result->actionStatus();
        $chartPoint = null;

        if (! is_null($actionStatus)) {
            $this->incrementActionCounters($batchCrafting, $actionStatus);
            $this->incrementDisposalCounters($batchCrafting, $result);
            $chartPoint = $this->recordChartPoint($batchCrafting, $result, $actionStatus);
        }

        $batchCrafting = $batchCrafting->fresh();
        $endReason = $result->endReason();

        if (! is_null($endReason)) {
            $this->completeBatch($batchCrafting, $endReason, $chartPoint);

            return false;
        }

        $this->broadcastStatus($batchCrafting->character, $chartPoint);
        event(new BatchCraftingMonitoringUpdated($batchCrafting->character_id));

        return true;
    }

    /**
     * Increment the running batch's action counters for the given operation outcome.
     *
     * @param BatchCrafting $batchCrafting
     * @param BatchCraftingActionStatus $actionStatus
     * @return void
     */
    private function incrementActionCounters(BatchCrafting $batchCrafting, BatchCraftingActionStatus $actionStatus): void
    {
        match ($actionStatus) {
            BatchCraftingActionStatus::FAILED => $batchCrafting->increment('failed_count'),
            BatchCraftingActionStatus::SKIPPED => $batchCrafting->increment('skipped_count'),
            BatchCraftingActionStatus::APPLIED => $batchCrafting->increment('applied_count'),
            BatchCraftingActionStatus::CRAFTED => $batchCrafting->increment('crafted_count'),
            BatchCraftingActionStatus::DISENCHANTED => $this->incrementCraftedWithProgressCounter($batchCrafting, 'disenchanted_count'),
            BatchCraftingActionStatus::USED => $this->incrementCraftedWithProgressCounter($batchCrafting, 'used_count'),
            BatchCraftingActionStatus::KEPT => $this->incrementCraftedWithColumn($batchCrafting, 'kept_count'),
            BatchCraftingActionStatus::SOLD => $this->incrementCraftedWithColumn($batchCrafting, 'sold_count'),
            BatchCraftingActionStatus::DESTROYED => $this->incrementCraftedWithColumn($batchCrafting, 'destroyed_count'),
            BatchCraftingActionStatus::LISTED => $this->incrementCraftedWithColumn($batchCrafting, 'listed_count'),
        };
    }

    /**
     * Count one crafted item and one more in the given progress counter.
     *
     * @param BatchCrafting $batchCrafting
     * @param string $key
     * @return void
     */
    private function incrementCraftedWithProgressCounter(BatchCrafting $batchCrafting, string $key): void
    {
        $batchCrafting->increment('crafted_count');
        $this->incrementProgressCounter($batchCrafting, $key);
    }

    /**
     * Count one crafted item and one more in the given outcome column.
     *
     * @param BatchCrafting $batchCrafting
     * @param string $column
     * @return void
     */
    private function incrementCraftedWithColumn(BatchCrafting $batchCrafting, string $column): void
    {
        $batchCrafting->increment('crafted_count');
        $batchCrafting->increment($column);
    }

    /**
     * Increment a counter persisted within the batch's progress data.
     *
     * @param BatchCrafting $batchCrafting
     * @param string $key
     * @return void
     */
    private function incrementProgressCounter(BatchCrafting $batchCrafting, string $key): void
    {
        $progress = $batchCrafting->fresh()->progress;
        $progress[$key] = ($progress[$key] ?? 0) + 1;
        $batchCrafting->update(['progress' => $progress]);
    }

    /**
     * Apply the operation's additional disposal counters, independently of the primary action counter.
     *
     * @param BatchCrafting $batchCrafting
     * @param BatchCraftingOperationResult $result
     * @return void
     */
    private function incrementDisposalCounters(BatchCrafting $batchCrafting, BatchCraftingOperationResult $result): void
    {
        if ($result->additionalSoldCount() > 0) {
            $batchCrafting->increment('sold_count', $result->additionalSoldCount());
        }

        if ($result->additionalDestroyedCount() > 0) {
            $batchCrafting->increment('destroyed_count', $result->additionalDestroyedCount());
        }

        if ($result->additionalDisenchantedCount() > 0) {
            $this->incrementProgressCounter($batchCrafting, 'disenchanted_count');
        }
    }

    /**
     * Record the cumulative resource totals and append one chart point for an attempted operation.
     *
     * @param BatchCrafting $batchCrafting
     * @param BatchCraftingOperationResult $result
     * @param BatchCraftingActionStatus $actionStatus
     * @return array|null
     */
    private function recordChartPoint(BatchCrafting $batchCrafting, BatchCraftingOperationResult $result, BatchCraftingActionStatus $actionStatus): ?array
    {
        if ($actionStatus === BatchCraftingActionStatus::SKIPPED) {
            return null;
        }

        $progress = $batchCrafting->fresh()->progress;
        $progress['gold_spent_total'] += $result->goldSpent();
        $progress['gold_gained_total'] += $result->goldGained();
        $progress['gold_dust_spent_total'] = ($progress['gold_dust_spent_total'] ?? 0) + $result->goldDustSpent();
        $progress['shards_spent_total'] = ($progress['shards_spent_total'] ?? 0) + $result->shardsSpent();
        $progress['copper_coins_spent_total'] = ($progress['copper_coins_spent_total'] ?? 0) + $result->copperCoinsSpent();

        $chartPoint = [
            'occurred_at' => now()->toJSON(),
            'successful' => $batchCrafting->crafted_count,
            'failed' => $batchCrafting->failed_count,
            'gold_spent' => $progress['gold_spent_total'],
            'gold_gained' => $progress['gold_gained_total'],
            'gold_dust_spent' => $progress['gold_dust_spent_total'],
            'shards_spent' => $progress['shards_spent_total'],
            'copper_coins_spent' => $progress['copper_coins_spent_total'],
        ];

        $progress['chart_points'][] = $chartPoint;
        $batchCrafting->update(['progress' => $progress]);

        return $chartPoint;
    }

    /**
     * Complete the Batch Crafting run with the supplied end reason.
     *
     * @param BatchCrafting $batchCrafting
     * @param BatchCraftingEndReason $reason
     * @param array|null $chartPoint
     * @return void
     */
    private function completeBatch(BatchCrafting $batchCrafting, BatchCraftingEndReason $reason, ?array $chartPoint = null): void
    {
        $attributes = [
            'status' => BatchCraftingStatus::COMPLETED->value,
            'completed_at' => now(),
            'ended_reason' => $reason->value,
        ];

        if ($reason === BatchCraftingEndReason::CANCELLED) {
            $attributes['cancelled_at'] = now();
        }

        $batchCrafting->update($attributes);
        $batchCrafting->refresh();

        $this->broadcastStatus($batchCrafting->character, $chartPoint);
        event(new UpdateCharacterStatus($batchCrafting->character));
        event(new BatchCraftingMonitoringUpdated($batchCrafting->character_id));
    }

    /**
     * Build the authoritative broadcast status snapshot and dispatch it for the character's user.
     *
     * @param Character $character
     * @param array|null $chartPoint
     * @return void
     */
    private function broadcastStatus(Character $character, ?array $chartPoint = null): void
    {
        $status = $this->batchCraftingStatusService->buildForBroadcast($character);

        event(new BatchCraftingStatusUpdated($character->user_id, $status, $chartPoint));
    }

    /**
     * Return the character's currently running Batch Crafting record, if any.
     *
     * @param Character $character
     * @return BatchCrafting|null
     */
    private function currentRunningBatchCrafting(Character $character): ?BatchCrafting
    {
        return BatchCrafting::where('character_id', $character->id)
            ->whereNull('completed_at')
            ->whereNull('cancelled_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Return the character's currently visible Batch Crafting record, if any.
     *
     * @param Character $character
     * @return BatchCrafting|null
     */
    private function currentVisibleBatchCrafting(Character $character): ?BatchCrafting
    {
        return BatchCrafting::where('character_id', $character->id)
            ->where('status', '!=', BatchCraftingStatus::INFO->value)
            ->where(function ($query) {
                $query->where(function ($runningQuery) {
                    $runningQuery->whereNull('completed_at')->whereNull('cancelled_at');
                })->orWhere(function ($endedQuery) {
                    $endedQuery->whereNull('panel_dismissed_at')
                        ->where(function ($reasonQuery) {
                            $reasonQuery->whereNotNull('completed_at')->orWhereNotNull('cancelled_at');
                        });
                });
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Return the message sent when a Batch Crafting run is scheduled to begin.
     *
     * @return string
     */
    private function startScheduledMessage(): string
    {
        return 'Batch Crafting is scheduled and will begin in one minute.';
    }
}
