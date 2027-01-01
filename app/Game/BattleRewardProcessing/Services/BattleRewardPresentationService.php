<?php

namespace App\Game\BattleRewardProcessing\Services;

use App\Flare\Models\Character;
use App\Flare\Models\CharacterBattleRewardRequest;
use App\Game\Automation\Delve\Events\DelveStatusUpdated;
use App\Game\Automation\Delve\Services\DelveStatusBroadcastService;
use App\Game\Automation\Exploration\Services\ExplorationLogService;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class BattleRewardPresentationService
{
    /**
     * @param BattleRewardLedgerService $battleRewardLedgerService
     * @param BattleRewardLiveUpdateService $battleRewardLiveUpdateService
     * @param BattleRewardMessageEmissionService $battleRewardMessageEmissionService
     * @param ExplorationLogService $explorationLogService
     * @param DelveStatusBroadcastService $delveStatusBroadcastService
     */
    public function __construct(
        private readonly BattleRewardLedgerService $battleRewardLedgerService,
        private readonly BattleRewardLiveUpdateService $battleRewardLiveUpdateService,
        private readonly BattleRewardMessageEmissionService $battleRewardMessageEmissionService,
        private readonly ExplorationLogService $explorationLogService,
        private readonly DelveStatusBroadcastService $delveStatusBroadcastService,
    ) {}

    /**
     * Present a completed reward request to the player: publish the final player updates, then emit its outbox messages in order.
     *
     * @param CharacterBattleRewardRequest $request
     * @return void
     */
    public function present(CharacterBattleRewardRequest $request): void
    {
        $this->runFinalPlayerUpdatesStep($request);

        $this->runMessageOutboxStep($request);
    }

    /**
     * Run the request's FINAL_PLAYER_UPDATES ledger step, publishing the authoritative live update and any source-specific update.
     *
     * @param CharacterBattleRewardRequest $request
     * @return void
     */
    private function runFinalPlayerUpdatesStep(CharacterBattleRewardRequest $request): void
    {
        $step = $request->steps()
            ->where('step_name', BattleRewardStepName::FINAL_PLAYER_UPDATES)
            ->first();

        if (is_null($step)) {
            throw new RuntimeException(
                'Reward request '.$request->id.' has no FINAL_PLAYER_UPDATES ledger row. The ledger is incomplete.',
            );
        }

        if ($step->status === BattleRewardStepStatus::COMPLETED) {
            $this->battleRewardLedgerService->log('step.skipped_completed', $request, $step);

            return;
        }

        $step = $this->battleRewardLedgerService->startStep($step);

        try {
            $this->dispatchFinalPlayerUpdates($request);
        } catch (Throwable $throwable) {
            $this->battleRewardLedgerService->failStep($step, $throwable);

            throw $throwable;
        }

        $this->battleRewardLedgerService->completeStep($step);
    }

    /**
     * Publish the authoritative live player update, plus the Exploration output or Delve status update for those sources.
     *
     * @param CharacterBattleRewardRequest $request
     * @return void
     */
    private function dispatchFinalPlayerUpdates(CharacterBattleRewardRequest $request): void
    {
        $character = Character::find($request->character_id);

        if (is_null($character)) {
            return;
        }

        Log::channel('reward_processing')->debug('Authoritative live reward update attempted.', [
            'character_id' => $character->id,
            'request_id' => $request->id,
        ]);

        $this->battleRewardLiveUpdateService->broadcast($character->id);

        if ($request->source_type === BattleRewardRequestSourceType::EXPLORATION) {
            $this->refreshExplorationOutput($character);
        }

        if ($request->source_type === BattleRewardRequestSourceType::AUTOMATION) {
            $this->broadcastDelveStatus($character);
        }
    }

    /**
     * Broadcast the Character's Delve status snapshot, logging instead of failing the presentation when it cannot be sent.
     *
     * @param Character $character
     * @return void
     */
    private function broadcastDelveStatus(Character $character): void
    {
        try {
            $this->delveStatusBroadcastService->broadcast($character);
        } catch (Throwable $throwable) {
            Log::warning('Non-critical broadcast event failed.', [
                'event_class' => DelveStatusUpdated::class,
                'exception_class' => $throwable::class,
                'exception' => $throwable->getMessage(),
                'character_id' => $character->id,
            ]);
        }
    }

    /**
     * Refresh the Character's Exploration output, logging instead of failing the presentation when the refresh cannot be sent.
     *
     * @param Character $character
     * @return void
     */
    private function refreshExplorationOutput(Character $character): void
    {
        try {
            $this->explorationLogService->outputForCharacter($character);
        } catch (Throwable $throwable) {
            Log::channel('reward_processing')->warning('Exploration output update failed. Reward row will not be marked failed.', [
                'character_id' => $character->id,
                'exception_class' => $throwable::class,
                'exception_message' => $throwable->getMessage(),
            ]);

            Log::warning('Unable to dispatch exploration reward queue update.', [
                'character_id' => $character->id,
                'exception_class' => $throwable::class,
                'exception' => $throwable->getMessage(),
            ]);
        }
    }

    /**
     * Run the request's MESSAGE_OUTBOX ledger step, emitting every unemitted message and the matching XP progression snapshot before each level up message.
     *
     * @param CharacterBattleRewardRequest $request
     * @return void
     */
    private function runMessageOutboxStep(CharacterBattleRewardRequest $request): void
    {
        $step = $request->steps()
            ->where('step_name', BattleRewardStepName::MESSAGE_OUTBOX)
            ->firstOrFail();

        if ($step->status === BattleRewardStepStatus::COMPLETED) {
            $this->battleRewardLedgerService->log('step.skipped_completed', $request, $step);

            return;
        }

        $step = $this->battleRewardLedgerService->startStep($step);

        try {
            $emittedCount = $this->battleRewardMessageEmissionService->emitPendingMessages($request);
        } catch (Throwable $throwable) {
            $this->battleRewardLedgerService->failStep($step, $throwable);

            throw $throwable;
        }

        $this->battleRewardLedgerService->completeStep($step, ['emitted_message_count' => $emittedCount]);
    }
}
