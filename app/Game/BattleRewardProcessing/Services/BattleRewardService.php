<?php

namespace App\Game\BattleRewardProcessing\Services;

use App\Flare\Models\Character;
use App\Flare\Models\CharacterBattleRewardRequest;
use App\Flare\Models\CharacterBattleRewardRequestMessage;
use App\Flare\Models\CharacterBattleRewardRequestStep;
use App\Flare\Models\ExplorationLog;
use App\Flare\Models\Item;
use App\Flare\Models\Monster;
use App\Game\Automation\Exploration\Services\ExplorationLogService;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Handlers\BattleMessageHandler;
use App\Game\BattleRewardProcessing\Handlers\FactionHandler;
use App\Game\BattleRewardProcessing\Handlers\FactionLoyaltyBountyHandler;
use App\Game\BattleRewardProcessing\Jobs\Events\WinterEventChristmasGiftHandler;
use App\Game\BattleRewardProcessing\Values\BattleRewardProcessingResult;
use App\Game\BattleRewardProcessing\Values\BattleRewardSharedContext;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Items\Builders\RandomAffixGenerator;
use App\Game\Core\Items\Values\RandomAffixTier;
use App\Game\Core\Services\DropCheckService;
use App\Game\Core\Services\GoldRush;
use App\Game\Core\Traits\SafelyBroadcastsEvents;
use App\Game\Events\Contracts\BattleGlobalEventParticipation;
use App\Game\Factions\FactionLoyalty\Events\FactionLoyaltyUpdate;
use App\Game\Factions\FactionLoyalty\Services\FactionLoyaltyService;
use App\Game\Gems\Progression\Services\GemWorldRewardService;
use App\Game\Gems\Values\AreaGemRewardEffect;
use App\Game\Messages\Builders\ServerMessageBuilder;
use App\Game\Messages\Types\CharacterMessageTypes;
use App\Game\Messages\Types\CurrenciesMessageTypes;
use App\Game\Monsters\Services\MonsterListService;
use App\Game\Skills\Contracts\SkillBonusQuery;
use App\Game\Skills\Services\SkillService;
use App\Game\Skills\Services\UpdateCharacterSkillsService;
use Closure;
use Facades\App\Game\Messages\Handlers\ServerMessageHandler;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class BattleRewardService
{
    use SafelyBroadcastsEvents;

    private ?Character $character;

    private ?Monster $monster;

    private ?BattleRewardSharedContext $sharedContext = null;

    private array $context = [];

    private array $earnedCurrencies = [];

    /**
     * @param BattleMessageHandler $battleMessageHandler
     * @param CharacterRewardService $characterRewardService
     * @param FactionHandler $factionHandler
     * @param FactionLoyaltyBountyHandler $factionLoyaltyBountyHandler
     * @param FactionLoyaltyService $factionLoyaltyService
     * @param GoldRush $goldRush
     * @param BattleLocationRewardService $battleLocationRewardService
     * @param DropCheckService $dropCheckService
     * @param WeeklyBattleService $weeklyBattleService
     * @param SecondaryRewardService $secondaryRewardService
     * @param BattleGlobalEventParticipation $battleGlobalEventParticipation
     * @param SkillService $skillService
     * @param UpdateCharacterSkillsService $updateCharacterSkillsService
     * @param BattleRewardLedgerService $battleRewardLedgerService
     * @param BattleRewardMessageContext $battleRewardMessageContext
     * @param RandomAffixGenerator $randomAffixGenerator
     * @param GemWorldRewardService $gemWorldRewardService
     * @param MonsterListService $monsterListService
     * @param BattleRewardMessageOutboxService $battleRewardMessageOutboxService
     * @param ServerMessageBuilder $serverMessageBuilder
     * @param SkillBonusQuery $skillBonusQuery
     */
    public function __construct(
        private readonly BattleMessageHandler $battleMessageHandler,
        private readonly CharacterRewardService $characterRewardService,
        private readonly FactionHandler $factionHandler,
        private readonly FactionLoyaltyBountyHandler $factionLoyaltyBountyHandler,
        private readonly FactionLoyaltyService $factionLoyaltyService,
        private readonly GoldRush $goldRush,
        private readonly BattleLocationRewardService $battleLocationRewardService,
        private readonly DropCheckService $dropCheckService,
        private readonly WeeklyBattleService $weeklyBattleService,
        private readonly SecondaryRewardService $secondaryRewardService,
        private readonly BattleGlobalEventParticipation $battleGlobalEventParticipation,
        private readonly SkillService $skillService,
        private readonly UpdateCharacterSkillsService $updateCharacterSkillsService,
        private readonly BattleRewardLedgerService $battleRewardLedgerService,
        private readonly BattleRewardMessageContext $battleRewardMessageContext,
        private readonly RandomAffixGenerator $randomAffixGenerator,
        private readonly GemWorldRewardService $gemWorldRewardService,
        private readonly MonsterListService $monsterListService,
        private readonly BattleRewardMessageOutboxService $battleRewardMessageOutboxService,
        private readonly ServerMessageBuilder $serverMessageBuilder,
        private readonly SkillBonusQuery $skillBonusQuery,
    ) {}

    /**
     * Register a heartbeat callback with the underlying Character reward service.
     *
     * @param ?Closure $callback
     * @return self
     */
    public function withHeartbeatCallback(?Closure $callback): self
    {
        $this->characterRewardService->withHeartbeatCallback($callback);

        return $this;
    }

    /**
     * Load the Character and Monster for reward processing.
     *
     * @param int $characterId
     * @param int $monsterId
     * @return BattleRewardService
     */
    public function setUp(int $characterId, int $monsterId): BattleRewardService
    {

        $this->character = Character::find($characterId);
        $this->monster = Monster::find($monsterId);
        $this->earnedCurrencies = [];

        return $this;
    }

    /**
     * Set the source-specific reward context used by the current reward execution.
     *
     * @param array $context
     * @return BattleRewardService
     */
    public function setContext(array $context): BattleRewardService
    {
        $this->context = $context;

        return $this;
    }

    /**
     * Process the legacy non-ledger battle reward pipeline for the currently set-up Character and Monster.
     *
     * @param bool $includeWinterEvent
     * @return void
     */
    public function processRewards(bool $includeWinterEvent = false): void
    {

        if (is_null($this->character) || is_null($this->monster)) {
            Log::channel('reward_processing')->debug('processRewards: skipped — character or monster is null.', [
                'character_id' => $this->character?->id,
                'monster_id' => $this->monster?->id,
            ]);

            return;
        }

        Log::channel('reward_processing')->debug('processRewards: entered.', [
            'character_id' => $this->character->id,
            'monster_id' => $this->monster->id,
            'has_exploration_log' => isset($this->context['exploration_log_id']),
        ]);

        $beforeSnapshot = null;

        if (isset($this->context['exploration_log_id'])) {
            $beforeSnapshot = $this->explorationRewardSnapshot();
        }

        Log::channel('reward_processing')->debug('processRewards: handleAwardSkillPoints start.', ['character_id' => $this->character->id]);
        $this->handleAwardSkillPoints();

        Log::channel('reward_processing')->debug('processRewards: handleFactionPoints start.', ['character_id' => $this->character->id]);
        $this->handleFactionPoints();

        Log::channel('reward_processing')->debug('processRewards: handleFactionLoyaltyBounty start.', ['character_id' => $this->character->id]);
        $this->handleFactionLoyaltyBounty();

        Log::channel('reward_processing')->debug('processRewards: handleCurrencyRewards start.', ['character_id' => $this->character->id]);
        $this->handleCurrencyRewards();

        Log::channel('reward_processing')->debug('processRewards: handleSpecificLocationRewards start.', ['character_id' => $this->character->id]);
        $this->handleSpecificLocationRewards();

        Log::channel('reward_processing')->debug('processRewards: handleItemDrops start.', ['character_id' => $this->character->id]);
        $this->handleItemDrops();

        Log::channel('reward_processing')->debug('processRewards: handleWeeklyFightRewards start.', ['character_id' => $this->character->id]);
        $this->handleWeeklyFightRewards();

        Log::channel('reward_processing')->debug('processRewards: handleSecondaryRewards start.', ['character_id' => $this->character->id]);
        $this->handleSecondaryRewards();

        Log::channel('reward_processing')->debug('processRewards: handleGlobalEventParticipation start.', ['character_id' => $this->character->id]);
        $this->handleGlobalEventParticipation();

        Log::channel('reward_processing')->debug('processRewards: handleAwardingXP start.', ['character_id' => $this->character->id]);
        $this->handleAwardingXP();

        Log::channel('reward_processing')->debug('processRewards: all reward steps completed.', ['character_id' => $this->character->id]);

        if (! is_null($beforeSnapshot)) {
            $log = ExplorationLog::find($this->context['exploration_log_id']);

            if (! is_null($log)) {
                $character = $this->character->refresh();

                Log::channel('reward_processing')->debug('processRewards: applying exploration reward context.', [
                    'character_id' => $character->id,
                    'exploration_log_id' => $this->context['exploration_log_id'],
                ]);

                ExplorationLogService::applyRewardContext(
                    $log,
                    $character,
                    $this->explorationRewardSnapshotWithEarnedCurrencies($beforeSnapshot, $character),
                    $this->context
                );
            }
        }

        Log::channel('reward_processing')->debug('processRewards: completed.', ['character_id' => $this->character->id]);

        if ($includeWinterEvent) {
            WinterEventChristmasGiftHandler::dispatch($this->character->id)->onConnection('event_battle_reward')->onQueue('event_battle_reward')->delay(now()->addSeconds(2));
        }
    }

    /**
     * Process every pending ledger step for the given reward request, resuming from checkpoints as needed.
     *
     * @param CharacterBattleRewardRequest $request
     * @param ?BattleRewardSharedContext $sharedContext
     * @return BattleRewardProcessingResult
     */
    public function processLedgerAwareRewards(CharacterBattleRewardRequest $request, ?BattleRewardSharedContext $sharedContext = null): BattleRewardProcessingResult
    {
        $this->sharedContext = $sharedContext;

        if (! $this->loadRewardSubject($request)) {
            return BattleRewardProcessingResult::success();
        }

        $this->battleRewardMessageContext->start($request->id, $this->character->id, $this->character->user_id);

        try {
            foreach ($this->battleRewardLedgerService->stepsForRequest($request) as $step) {
                if ($step->status === BattleRewardStepStatus::COMPLETED) {
                    $this->battleRewardLedgerService->log('step.skipped_completed', $request, $step);

                    continue;
                }

                if (in_array($step->step_name, [BattleRewardStepName::FINAL_PLAYER_UPDATES, BattleRewardStepName::MESSAGE_OUTBOX], true)) {
                    break;
                }

                $failedResult = $this->executeLedgerStep($request, $step);

                if (! is_null($failedResult)) {
                    return $failedResult;
                }
            }

            return BattleRewardProcessingResult::success();
        } finally {
            $this->battleRewardMessageContext->clear();
        }
    }

    /**
     * Run one pending ledger step, recording its completion or failure, and return the failed result when it fails.
     *
     * @param CharacterBattleRewardRequest $request
     * @param CharacterBattleRewardRequestStep $step
     * @return BattleRewardProcessingResult|null
     */
    private function executeLedgerStep(CharacterBattleRewardRequest $request, CharacterBattleRewardRequestStep $step): ?BattleRewardProcessingResult
    {
        $this->battleRewardMessageContext->setStep($step->step_name);
        $stepStartedAtNs = hrtime(true);
        $stepResult = 'failed';
        $step = $this->battleRewardLedgerService->startStep($step, $this->payloadForStep($request, $step));

        try {
            $result = $this->runLedgerStep($request, $step);
            $stepResult = 'completed';

            if ($step->refresh()->status !== BattleRewardStepStatus::COMPLETED) {
                $this->battleRewardLedgerService->completeStep($step, array_merge($result, [
                    'elapsed_ms' => intdiv(hrtime(true) - $stepStartedAtNs, 1_000_000),
                ]));
            }

            return null;
        } catch (Throwable $throwable) {
            $this->battleRewardLedgerService->failStep($step, $throwable);

            return BattleRewardProcessingResult::failed($throwable);
        } finally {
            Log::channel('reward_processing')->info('Ledger step execution summary.', [
                'character_id' => $request->character_id,
                'request_id' => $request->id,
                'source_type' => $request->source_type?->value,
                'step_name' => $step->step_name->value,
                'elapsed_ms' => intdiv(hrtime(true) - $stepStartedAtNs, 1_000_000),
                'result' => $stepResult,
            ]);

            $this->battleRewardMessageContext->clearStep();
        }
    }

    /**
     * Load the character, and the monster for battle-like requests, returning whether the request still has a subject.
     *
     * @param CharacterBattleRewardRequest $request
     * @return bool
     */
    private function loadRewardSubject(CharacterBattleRewardRequest $request): bool
    {
        if ($request->source_type === BattleRewardRequestSourceType::FACTION_LOYALTY) {
            return $this->loadFactionLoyaltySubject($request);
        }

        return $this->loadBattleSubject($request);
    }

    /**
     * Load the character for a faction loyalty request, returning whether the character still exists.
     *
     * @param CharacterBattleRewardRequest $request
     * @return bool
     */
    private function loadFactionLoyaltySubject(CharacterBattleRewardRequest $request): bool
    {
        $this->character = Character::find($request->character_id);
        $this->earnedCurrencies = [];

        return ! is_null($this->character);
    }

    /**
     * Load the character, monster and context for a battle-like request, returning whether both still exist.
     *
     * @param CharacterBattleRewardRequest $request
     * @return bool
     */
    private function loadBattleSubject(CharacterBattleRewardRequest $request): bool
    {
        $payload = $request->handler_payload;

        $this->setUp($request->character_id, $payload['monster_id']);
        $this->setContext($payload['context'] ?? []);

        return ! is_null($this->character) && ! is_null($this->monster);
    }

    /**
     * Execute the reward handling logic for a single ledger step and return its result payload.
     *
     * @param CharacterBattleRewardRequest $request
     * @param CharacterBattleRewardRequestStep $step
     * @return array
     */
    private function runLedgerStep(
        CharacterBattleRewardRequest $request,
        CharacterBattleRewardRequestStep $step,
    ): array {
        match ($step->step_name) {
            BattleRewardStepName::BUILD_REWARD_PLAN => null,
            BattleRewardStepName::SKILL_POINTS => $this->handleAwardSkillPoints(),
            BattleRewardStepName::FACTION_POINTS => $this->handleFactionPoints(),
            BattleRewardStepName::FACTION_LOYALTY_BOUNTY => $this->handleFactionLoyaltyBounty(),
            BattleRewardStepName::CURRENCY_REWARDS => $this->handleLedgerCurrencyRewards($step),
            BattleRewardStepName::SPECIFIC_LOCATION_REWARDS => $this->handleLedgerSpecificLocationRewards($step),
            BattleRewardStepName::ITEM_DROPS => $this->handleLedgerItemDrops($step),
            BattleRewardStepName::WEEKLY_REWARDS => $this->handleWeeklyFightRewards(),
            BattleRewardStepName::SECONDARY_REWARDS => $this->handleSecondaryRewards(),
            BattleRewardStepName::GLOBAL_EVENT_PARTICIPATION => $this->handleGlobalEventParticipation(),
            BattleRewardStepName::XP => $this->handleLedgerAwardingXp($step),
            BattleRewardStepName::GEM_WORLD_REWARDS => $this->handleLedgerGemWorldRewards($step),
            BattleRewardStepName::EXPLORATION_CONTEXT => $this->handleLedgerExplorationContext($request),
            BattleRewardStepName::WINTER_EVENT => $this->handleLedgerWinterEvent(),
            BattleRewardStepName::FACTION_LOYALTY_FAME => $this->handleFactionLoyaltyFameStep($request, $step),
            BattleRewardStepName::FACTION_LOYALTY_CURRENCIES => $this->handleFactionLoyaltyCurrenciesStep($request, $step),
            BattleRewardStepName::FACTION_LOYALTY_UNIQUE_ITEM => $this->handleFactionLoyaltyUniqueItemStep($step),
            BattleRewardStepName::FACTION_LOYALTY_XP => $this->handleFactionLoyaltyXpStep($request, $step),
            BattleRewardStepName::FINAL_PLAYER_UPDATES,
            BattleRewardStepName::MESSAGE_OUTBOX => null,
        };

        return ['character_level' => $this->character?->level, 'character_xp' => $this->character?->xp];
    }

    /**
     * Build the persisted step payload, seeding it on first execution and reusing it on resume.
     *
     * @param CharacterBattleRewardRequest $request
     * @param CharacterBattleRewardRequestStep $step
     * @return array
     */
    private function payloadForStep(CharacterBattleRewardRequest $request, CharacterBattleRewardRequestStep $step): array
    {
        if ($step->step_name !== BattleRewardStepName::BUILD_REWARD_PLAN) {
            return $step->payload_json ?? [];
        }

        if ($request->source_type === BattleRewardRequestSourceType::FACTION_LOYALTY) {
            return [
                'character_id' => $this->character->id,
                'source_type' => $request->source_type?->value,
                'source_id' => $request->source_id,
                'handler_payload' => $request->handler_payload,
                'started_at' => now()->toIso8601String(),
            ];
        }

        return [
            'character_id' => $this->character->id,
            'monster_id' => $this->monster->id,
            'source_type' => $request->source_type?->value,
            'source_id' => $request->source_id,
            'handler_payload' => $request->handler_payload,
            'context' => $this->context,
            'total_creatures' => $this->context['total_creatures'] ?? null,
            'total_xp' => $this->context['total_xp'] ?? null,
            'total_skill_xp' => $this->context['total_skill_xp'] ?? null,
            'total_faction_points' => $this->context['total_faction_points'] ?? null,
            'exploration_log_id' => $this->context['exploration_log_id'] ?? null,
            'starting' => $this->explorationRewardSnapshot(),
            'started_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Award the ledger-planned XP for the step once, persisting the Character, its XP checkpoint, and its level up messages together.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleLedgerAwardingXp(CharacterBattleRewardRequestStep $step): void
    {
        $step = $this->planLedgerXp($step);
        $payload = $step->payload_json;

        $this->sendExplorationXpMessage($step, $payload['total_xp']);

        $this->applyUnappliedCheckpointedXp($step, $payload);

        $this->character = $this->character->refresh();

        $this->sendManualXpMessage($step, $payload['total_xp']);

        $this->writeFinalXpCheckpoint($step, $payload);
    }

    /**
     * Persist the XP step's planned award before it is applied, calculating it from the Monster when the reward context does not supply it.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return CharacterBattleRewardRequestStep
     */
    private function planLedgerXp(CharacterBattleRewardRequestStep $step): CharacterBattleRewardRequestStep
    {
        $payload = $step->payload_json ?? [];

        if (isset($payload['total_xp'])) {
            return $step;
        }

        $totalXp = $this->context['total_xp'] ?? null;

        if (is_null($totalXp)) {
            $totalXp = $this->characterRewardService->setCharacter($this->character)->fetchXpForMonster($this->monster, $this->sharedContext?->resolvedAreaGemEffects());

            $xpCalculationFailure = $this->characterRewardService->xpCalculationFailure();

            if (! is_null($xpCalculationFailure)) {
                throw $xpCalculationFailure;
            }
        }

        return $this->battleRewardLedgerService->updateStepPayload($step, array_merge($payload, [
            'total_xp' => $totalXp,
            'starting_level' => $this->character->level,
            'starting_xp' => $this->character->xp,
            'source_request_id' => $step->character_battle_reward_request_id,
            'source_type' => $step->request?->source_type?->value,
            'source_id' => $step->request?->source_id,
            'max_level_context' => [
                'current_level' => $this->character->level,
            ],
            'planned_at' => now()->toIso8601String(),
        ]));
    }

    /**
     * Apply the step's remaining XP unless its checkpoint proves the XP was already applied.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param array $payload
     * @return void
     */
    private function applyUnappliedCheckpointedXp(CharacterBattleRewardRequestStep $step, array $payload): void
    {
        $checkpoint = $step->checkpoint_json ?? [];

        if (($checkpoint['remaining_xp'] ?? null) === 0) {
            return;
        }

        $this->characterRewardService
            ->setCharacter($this->character)
            ->distributeCheckpointedXp($checkpoint['remaining_xp'] ?? $payload['total_xp'], $this->xpCheckpointCallback($step, $payload));
    }

    /**
     * Build the callback that checkpoints the applied XP with its ordered progression and stores one level up message per trigger, inside the XP transaction.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param array $payload
     * @return Closure
     */
    private function xpCheckpointCallback(CharacterBattleRewardRequestStep $step, array $payload): Closure
    {
        return function (int $appliedXp, int $levelsAwarded, Character $character, array $progression) use ($step, $payload): void {
            $this->battleRewardLedgerService->checkpointStep($step->refresh(), [
                'applied_xp' => $payload['total_xp'],
                'levels_awarded' => $levelsAwarded,
                'current_level' => $character->level,
                'current_xp' => $character->xp,
                'remaining_xp' => 0,
                'last_checkpoint_at' => now()->toIso8601String(),
                'progression' => $progression,
            ]);

            $this->storeLevelUpMessages($step, $character, $progression);
        };
    }

    /**
     * Store the ordered level up messages for the progression snapshots in the step's durable outbox.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param Character $character
     * @param array $progression
     * @return void
     */
    private function storeLevelUpMessages(CharacterBattleRewardRequestStep $step, Character $character, array $progression): void
    {
        if ($progression === []) {
            return;
        }

        $this->battleRewardMessageOutboxService->storeMessages(
            $step->character_battle_reward_request_id,
            $character->id,
            $character->user_id,
            $step->step_name->value,
            array_map(fn (array $snapshot): array => [
                'message' => $this->serverMessageBuilder->buildWithAdditionalInformation(CharacterMessageTypes::LEVEL_UP, $snapshot['level']),
            ], $progression),
        );
    }

    /**
     * Send the Exploration aggregate XP message once for the request.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param int $totalXp
     * @return void
     */
    private function sendExplorationXpMessage(CharacterBattleRewardRequestStep $step, int $totalXp): void
    {
        if (! isset($this->context['total_xp'], $this->context['total_creatures'])) {
            return;
        }

        if ($this->hasStoredXpMessage($step, 'You slaughtered:%')) {
            return;
        }

        $this->battleMessageHandler->handleMessageForExplorationXp(
            $this->character->user,
            $this->context['total_creatures'],
            $totalXp,
        );
    }

    /**
     * Send the per-kill XP message once for a non-Exploration request.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param int $totalXp
     * @return void
     */
    private function sendManualXpMessage(CharacterBattleRewardRequestStep $step, int $totalXp): void
    {
        if ($step->request?->source_type === BattleRewardRequestSourceType::EXPLORATION) {
            return;
        }

        if ($this->hasStoredXpMessage($step, 'You gained:%')) {
            return;
        }

        $this->battleMessageHandler->handleXPMessage(
            $this->character->user,
            $totalXp,
            $this->character->xp,
        );
    }

    /**
     * Determine whether the request already stored an XP step message matching the pattern.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param string $messagePattern
     * @return bool
     */
    private function hasStoredXpMessage(CharacterBattleRewardRequestStep $step, string $messagePattern): bool
    {
        return CharacterBattleRewardRequestMessage::where('character_battle_reward_request_id', $step->character_battle_reward_request_id)
            ->where('step_name', BattleRewardStepName::XP)
            ->where('message', 'like', $messagePattern)
            ->exists();
    }

    /**
     * Write the step's final XP checkpoint from the current Character, keeping the progression timeline recorded when the XP was applied.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @param array $payload
     * @return void
     */
    private function writeFinalXpCheckpoint(CharacterBattleRewardRequestStep $step, array $payload): void
    {
        $step = $step->refresh();

        $this->battleRewardLedgerService->checkpointStep($step, array_merge($step->checkpoint_json ?? [], [
            'applied_xp' => $payload['total_xp'],
            'levels_awarded' => max(0, $this->character->level - $payload['starting_level']),
            'current_level' => $this->character->level,
            'current_xp' => $this->character->xp,
            'remaining_xp' => 0,
            'last_checkpoint_at' => now()->toIso8601String(),
        ]));
    }

    /**
     * Apply the Gem World rewards for a battle inside a generated Gem World, completing the step as not applied elsewhere.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleLedgerGemWorldRewards(CharacterBattleRewardRequestStep $step): void
    {
        $gameMap = $this->character->map?->gameMap;

        if (is_null($gameMap) || ! $gameMap->isGeneratedGemMap()) {
            $this->battleRewardLedgerService->completeStep($step, ['applied' => false, 'reason' => 'not_a_gem_world']);

            return;
        }

        $totalKills = $this->context['total_creatures'] ?? 1;
        $effectiveMonster = $this->monsterListService->getMonsterForFight($this->character, $this->monster->id);

        if (is_null($effectiveMonster)) {
            $this->battleRewardLedgerService->completeStep($step, ['applied' => false, 'reason' => 'monster_not_found']);

            return;
        }

        $applicationResult = $this->gemWorldRewardService->applyToLedgerStep(
            $step,
            $this->character,
            $effectiveMonster,
            $totalKills,
            $this->earnedCurrencies,
        );

        if (! $applicationResult->successful()) {
            throw $applicationResult->failure() ?? new RuntimeException(
                'Gem World reward processing failed without a recorded failure for request '.$step->character_battle_reward_request_id.'.',
            );
        }

        $result = $applicationResult->result() ?? [];

        $this->character = $this->character->refresh();

        $this->battleRewardLedgerService->completeStep($step->refresh(), $result);
    }

    /**
     * Plan and apply the ledger-tracked currency rewards for the step, checking for a Gold Rush.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleLedgerCurrencyRewards(CharacterBattleRewardRequestStep $step): void
    {
        $totalKills = isset($this->context['total_creatures']) ? $this->context['total_creatures'] : 1;
        $payload = $step->payload_json ?? [];
        $characterRewardService = $this->characterRewardService->setCharacter($this->character);

        if (! isset($payload['plan'])) {
            $payload['plan'] = $characterRewardService->planCurrencies($this->monster, $totalKills);

            $payload['planned_at'] = now()->toIso8601String();
            $step = $this->battleRewardLedgerService->updateStepPayload($step, $payload);
        }

        $goldBeforeReward = $this->character->gold;

        $this->earnedCurrencies = $characterRewardService->applyPlannedCurrencies($payload['plan'], $this->sharedContext?->resolvedAreaGemEffects());

        $currencyCalculationFailure = $characterRewardService->currencyCalculationFailure();

        if (! is_null($currencyCalculationFailure)) {
            throw $currencyCalculationFailure;
        }

        $character = $this->character->refresh();
        $goldGained = $character->gold - $goldBeforeReward;

        $this->goldRush->processPotentialGoldRush($character, $goldGained, false);

        $this->character = $character->refresh();

        $this->battleRewardLedgerService->completeStep($step, [
            'applied' => true,
            'currencies' => $this->earnedCurrencies,
        ]);
    }

    /**
     * Plan and apply the ledger-tracked item drops for the step.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleLedgerItemDrops(CharacterBattleRewardRequestStep $step): void
    {
        $totalKills = isset($this->context['total_creatures']) ? $this->context['total_creatures'] : 1;
        $payload = $step->payload_json ?? [];

        if (! isset($payload['plan'])) {
            $lootingChance = $this->skillBonusQuery->skillBonus($this->character->skills->where('name', '=', 'Looting')->first());
            $payload['plan'] = $this->dropCheckService->planDrops($this->character, $this->monster, $totalKills, $lootingChance, $this->sharedContext?->resolvedAreaGemEffects());
            $payload['planned_at'] = now()->toIso8601String();
            $step = $this->battleRewardLedgerService->updateStepPayload($step, $payload);
        }

        $this->addDropRewardTotals(
            $this->dropCheckService->applyPlannedDrops($this->character, $this->monster, $payload['plan'])
        );

        $this->character = $this->character->refresh();

        $this->battleRewardLedgerService->completeStep($step, [
            'applied' => true,
            'drop_count' => count($payload['plan']['drops'] ?? []),
        ]);
    }

    /**
     * Plan and apply the ledger-tracked special Location reward for the step.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleLedgerSpecificLocationRewards(CharacterBattleRewardRequestStep $step): void
    {
        $payload = $step->payload_json ?? [];
        $totalKills = isset($this->context['total_creatures']) ? $this->context['total_creatures'] : 1;

        if (! isset($payload['plan'])) {
            $payload['plan'] = $this->battleLocationRewardService
                ->setContext($this->character, $this->monster)
                ->planLocationReward($this->character, $this->monster, [
                    'request_id' => $step->character_battle_reward_request_id,
                    'kill_count' => $totalKills,
                ], $this->sharedContext);

            $payload['planned_at'] = now()->toIso8601String();

            $step = $this->battleRewardLedgerService->updateStepPayload($step, $payload);
        }

        $payload = $step->payload_json ?? [];

        $result = $this->battleLocationRewardService
            ->setContext($this->character, $this->monster)
            ->applyPlannedLocationReward($this->character, $payload['plan']);

        $this->character = $this->character->refresh();

        foreach (($result['currencies'] ?? []) as $currency => $amount) {
            if ($amount > 0) {
                $this->earnedCurrencies[$currency] = ($this->earnedCurrencies[$currency] ?? 0) + $amount;
            }
        }

        $this->battleRewardLedgerService->completeStep($step, [
            'applied' => true,
            'handler' => $payload['plan']['handler'] ?? null,
            'currencies' => $result['currencies'] ?? [],
            'item_count' => $result['item_count'] ?? 0,
            'event_created' => $result['event_created'] ?? false,
            'noop' => $result['noop'] ?? false,
        ]);
    }

    /**
     * Apply the completed Exploration reward context to the active Exploration Log, if one is present.
     *
     * @param CharacterBattleRewardRequest $request
     * @return void
     */
    private function handleLedgerExplorationContext(CharacterBattleRewardRequest $request): void
    {
        if (! isset($this->context['exploration_log_id'])) {
            return;
        }

        $planStep = $request->steps()
            ->where('step_name', BattleRewardStepName::BUILD_REWARD_PLAN)
            ->first();

        $beforeSnapshot = $planStep?->payload_json['starting'] ?? null;

        if (is_null($beforeSnapshot)) {
            return;
        }

        $log = ExplorationLog::find($this->context['exploration_log_id']);

        if (is_null($log)) {
            Log::channel('reward_ledger')->debug('exploration_context.missing_log', [
                'character_id' => $request->character_id,
                'request_id' => $request->id,
                'step_name' => BattleRewardStepName::EXPLORATION_CONTEXT->value,
                'source_type' => $request->source_type?->value,
                'source_id' => $request->source_id,
            ]);

            return;
        }

        $character = $this->character->refresh();

        ExplorationLogService::applyRewardContext(
            $log,
            $character,
            $this->explorationRewardSnapshotWithEarnedCurrencies($beforeSnapshot, $character),
            $this->context
        );
    }

    /**
     * Dispatch the delayed Winter Event Christmas gift handler for the Character.
     *
     * @return void
     */
    private function handleLedgerWinterEvent(): void
    {
        WinterEventChristmasGiftHandler::dispatch($this->character->id)
            ->onConnection('event_battle_reward')
            ->onQueue('event_battle_reward')
            ->delay(now()->addSeconds(2));
    }

    /**
     * Send the Faction Loyalty fame progress message once for the request.
     *
     * @param CharacterBattleRewardRequest $request
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleFactionLoyaltyFameStep(CharacterBattleRewardRequest $request, CharacterBattleRewardRequestStep $step): void
    {
        $hasFameMessage = CharacterBattleRewardRequestMessage::where('character_battle_reward_request_id', $request->id)
            ->where('step_name', BattleRewardStepName::FACTION_LOYALTY_FAME)
            ->exists();

        if ($hasFameMessage) {
            return;
        }

        $handlerPayload = $request->handler_payload;

        ServerMessageHandler::sendBasicMessage(
            $this->character->user,
            'Your fame with: '.($handlerPayload['npc_name'] ?? 'the NPC').
            ' on Plane: '.($handlerPayload['game_map_name'] ?? 'Surface').
            ' is now level: '.($handlerPayload['reward_level'] ?? 0).
            ' out of: '.($handlerPayload['max_level'] ?? 0).'. You also got some XP and other rewards!'
        );
    }

    /**
     * Apply the Faction Loyalty currency reward for the request and complete the ledger step.
     *
     * @param CharacterBattleRewardRequest $request
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleFactionLoyaltyCurrenciesStep(CharacterBattleRewardRequest $request, CharacterBattleRewardRequestStep $step): void
    {
        $handlerPayload = $request->handler_payload;
        $goldAmount = $handlerPayload['gold_amount'] ?? 0;
        $goldDustAmount = $handlerPayload['gold_dust_amount'] ?? 0;
        $shardsAmount = $handlerPayload['shards_amount'] ?? 0;

        $character = $this->character->refresh();

        $character->update([
            'gold' => min($character->gold + $goldAmount, CurrencyLimit::MAX_GOLD),
            'gold_dust' => min($character->gold_dust + $goldDustAmount, CurrencyLimit::MAX_GOLD_DUST),
            'shards' => min($character->shards + $shardsAmount, CurrencyLimit::MAX_SHARDS),
        ]);

        $this->character = $character->refresh();

        $this->battleMessageHandler->handleCurrencyGainMessage(
            $this->character->user, CurrenciesMessageTypes::GOLD, $goldAmount, $this->character->gold
        );
        $this->battleMessageHandler->handleCurrencyGainMessage(
            $this->character->user, CurrenciesMessageTypes::GOLD_DUST, $goldDustAmount, $this->character->gold_dust
        );
        $this->battleMessageHandler->handleCurrencyGainMessage(
            $this->character->user, CurrenciesMessageTypes::SHARDS, $shardsAmount, $this->character->shards
        );

        $this->battleRewardLedgerService->completeStep($step, [
            'applied' => true,
            'gold' => $goldAmount,
            'gold_dust' => $goldDustAmount,
            'shards' => $shardsAmount,
        ]);
    }

    /**
     * Award the Faction Loyalty unique item reward for the step, if one has not already been applied.
     *
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleFactionLoyaltyUniqueItemStep(CharacterBattleRewardRequestStep $step): void
    {
        $existingResult = $step->result_json ?? [];

        if (isset($existingResult['applied']) && $existingResult['applied'] === true) {
            $this->battleRewardLedgerService->completeStep($step);

            return;
        }

        $item = Item::whereNull('specialty_type')
            ->whereNull('item_prefix_id')
            ->whereNull('item_suffix_id')
            ->whereDoesntHave('appliedHolyStacks')
            ->whereNotIn('type', ['alchemy', 'artifact', 'trinket', 'quest'])
            ->inRandomOrder()
            ->first();

        if (is_null($item)) {
            return;
        }

        $randomAffixGenerator = $this->randomAffixGenerator->setCharacter($this->character)
            ->setPaidAmount(RandomAffixTier::LEGENDARY->value);

        $newItem = $item->duplicate();

        $newItem->update([
            'item_prefix_id' => $randomAffixGenerator->generateAffix('prefix')->id,
            'item_suffix_id' => $randomAffixGenerator->generateAffix('suffix')->id,
        ]);

        $slot = $this->character->inventory->slots()->create([
            'inventory_id' => $this->character->inventory->id,
            'item_id' => $newItem->id,
        ]);

        ServerMessageHandler::sendBasicMessageWithId(
            $this->character->user,
            'You found something Unique in value child. A simple reward: '.$item->affix_name,
            $slot->id
        );

        $this->battleRewardLedgerService->completeStep($step, [
            'applied' => true,
            'item_id' => $newItem->id,
            'slot_id' => $slot->id,
        ]);
    }

    /**
     * Award the ledger-planned Faction Loyalty XP for the step, checkpointing progress as it is applied.
     *
     * @param CharacterBattleRewardRequest $request
     * @param CharacterBattleRewardRequestStep $step
     * @return void
     */
    private function handleFactionLoyaltyXpStep(CharacterBattleRewardRequest $request, CharacterBattleRewardRequestStep $step): void
    {
        $payload = $step->payload_json ?? [];

        if (! isset($payload['total_xp'])) {
            $handlerPayload = $request->handler_payload;
            $xpAmount = $handlerPayload['xp_amount'] ?? 0;

            $payload = array_merge($payload, [
                'total_xp' => $xpAmount > 0 ? $xpAmount : 1000,
                'starting_level' => $this->character->level,
                'starting_xp' => $this->character->xp,
                'source_request_id' => $step->character_battle_reward_request_id,
                'source_type' => $request->source_type?->value,
                'source_id' => $request->source_id,
                'planned_at' => now()->toIso8601String(),
            ]);

            $step = $this->battleRewardLedgerService->updateStepPayload($step, $payload);
        }

        $this->applyUnappliedCheckpointedXp($step, $payload);

        $this->character = $this->character->refresh();

        $handlerPayload = $request->handler_payload;

        $hasXpMessage = CharacterBattleRewardRequestMessage::where('character_battle_reward_request_id', $request->id)
            ->where('step_name', BattleRewardStepName::FACTION_LOYALTY_XP)
            ->exists();

        if (! $hasXpMessage) {
            $this->battleMessageHandler->handleFactionLoyaltyXp(
                $this->character->user,
                $payload['total_xp'],
                $handlerPayload['new_fame_level'] ?? 0,
                $handlerPayload['npc_name'] ?? 'the NPC',
            );
        }

        $this->writeFinalXpCheckpoint($step, $payload);
    }

    /**
     * Capture the Character's pre-reward state used to compute Exploration Log reward deltas.
     *
     * @return array
     */
    private function explorationRewardSnapshot(): array
    {
        $trainingSkill = $this->character->skills()->where('currently_training', true)->first();
        $gameMapId = $this->character->map?->game_map_id;
        $faction = ! is_null($gameMapId)
            ? $this->character->factions()->where('game_map_id', $gameMapId)->first()
            : null;

        return [
            'xp' => $this->character->xp,
            'skill_id' => $trainingSkill?->id,
            'skill_xp' => $trainingSkill?->xp ?? 0,
            'faction_id' => $faction?->id,
            'faction_points' => $faction?->current_points ?? 0,
            'level' => $this->character->level,
            'gold' => $this->character->gold,
            'gold_dust' => $this->character->gold_dust,
            'shards' => $this->character->shards,
            'copper_coins' => $this->character->copper_coins,
        ];
    }

    /**
     * Fold the earned currencies for this reward into the Exploration Log's before-snapshot.
     *
     * @param array $beforeSnapshot
     * @param Character $character
     * @return array
     */
    private function explorationRewardSnapshotWithEarnedCurrencies(array $beforeSnapshot, Character $character): array
    {
        foreach ($this->earnedCurrencies as $currency => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $beforeSnapshot[$currency] = $character->getAttribute($currency) - $amount;
        }

        return $beforeSnapshot;
    }

    /**
     * Handle awarding XP and Skill XP
     *
     * @return void
     */
    private function handleAwardingXP(): void
    {
        if (! isset($this->context['total_xp']) && ! isset($this->context['total_creatures'])) {
            $this->characterRewardService->setCharacter($this->character)
                ->distributeCharacterXP($this->monster);

            $this->character = $this->character->refresh();

            return;
        }

        $totalXP = $this->context['total_xp'];
        $totalCreatures = $this->context['total_creatures'];

        $user = $this->character->user;

        $this->battleMessageHandler->handleMessageForExplorationXp($user, $totalCreatures, $totalXP);

        $this->characterRewardService->setCharacter($this->character)->distributeSpecifiedXp($totalXP);

        $this->character = $this->character->refresh();
    }

    /**
     * Handle awarding skill experience.
     *
     * @return void
     */
    private function handleAwardSkillPoints(): void
    {

        if (! isset($this->context['total_skill_xp'])) {
            $this->characterRewardService->setCharacter($this->character)
                ->distributeSkillXP($this->monster);

            $this->character = $this->character->refresh();
            $this->broadcastTrainingSkillProgress();

            return;
        }

        $totalSkillPoints = $this->context['total_skill_xp'];

        $this->skillService->setSkillInTraining($this->character)->giveXpToTrainingSkill($this->character, $totalSkillPoints);

        $this->character = $this->character->refresh();
        $this->broadcastTrainingSkillProgress();
    }

    /**
     * Broadcast the current Training Skill progress when the Character is actively training.
     *
     * @return void
     */
    private function broadcastTrainingSkillProgress(): void
    {
        if (! $this->character->skills()->where('currently_training', true)->exists()) {
            return;
        }

        $this->updateCharacterSkillsService->updateCharacterSkills($this->character);
    }

    /**
     * Handle awarding faction points.
     *
     * @return void
     */
    private function handleFactionPoints(): void
    {
        $gameMap = $this->character->map->gameMap;

        if ($gameMap->mapType()->isPurgatory()) {
            return;
        }

        if (isset($this->context['total_faction_points'])) {
            $this->factionHandler->awardFactionPointsFromBatch($this->character, $this->context['total_faction_points']);

            $this->character = $this->character->refresh();

            return;
        }

        if ($this->character->is_auto_battling) {
            return;
        }

        $this->factionHandler->handleFaction($this->character, $this->monster);

        $this->character = $this->character->refresh();
    }

    /**
     * Handles Faction Bounties.
     *
     * @return void
     */
    private function handleFactionLoyaltyBounty(): void
    {
        $gameMap = $this->character->map->gameMap;

        if ($gameMap->mapType()->isPurgatory()) {
            return;
        }

        if (! isset($this->context['total_creatures'])) {
            $this->factionLoyaltyBountyHandler->handleBounty($this->character, $this->monster);

            $this->character = $this->character->refresh();

            $this->sendFactionLoyaltyUpdateEvent();

            return;
        }

        $totalCreatures = $this->context['total_creatures'];

        $this->factionLoyaltyBountyHandler->handleBounty($this->character, $this->monster, $totalCreatures);

        $this->character = $this->character->refresh();

        $this->sendFactionLoyaltyUpdateEvent();
    }

    /**
     * Send the faction loyalty update event when the character is pledged to a faction.
     *
     * @return void
     */
    private function sendFactionLoyaltyUpdateEvent(): void
    {
        if ($this->context['skip_faction_loyalty_update_event'] ?? false) {
            return;
        }

        $loyaltyInfo = $this->factionLoyaltyService->getLoyaltyInfoForPlane($this->character);

        if ($loyaltyInfo['status'] !== 200) {
            return;
        }

        $this->safelyDispatchBroadcastEvent(
            new FactionLoyaltyUpdate($this->character->user, $loyaltyInfo),
            ['character_id' => $this->character->id]
        );
    }

    /**
     * Handle currency rewards
     *
     * @return void
     */
    private function handleCurrencyRewards(): void
    {
        $totalKills = 1;

        if (isset($this->context['total_creatures'])) {
            $totalKills = $this->context['total_creatures'];
        }

        $goldBeforeReward = $this->character->gold;

        $this->earnedCurrencies = $this->characterRewardService->setCharacter($this->character)->giveCurrencies($this->monster, $totalKills);

        $character = $this->character->refresh();
        $goldGained = $character->gold - $goldBeforeReward;

        $this->goldRush->processPotentialGoldRush($character, $goldGained, false);

        $this->character = $character->refresh();
    }

    /**
     * Handle specific location rewards
     *
     * @return void
     */
    private function handleSpecificLocationRewards(): void
    {
        $totalKills = 1;

        if (isset($this->context['total_creatures'])) {
            $totalKills = $this->context['total_creatures'];
        }

        $earnedLocationCurrencies = $this->battleLocationRewardService
            ->setContext($this->character, $this->monster)
            ->handleLocationSpecificRewards($totalKills);

        foreach ($earnedLocationCurrencies as $currency => $amount) {
            if ($amount > 0) {
                $this->earnedCurrencies[$currency] = ($this->earnedCurrencies[$currency] ?? 0) + $amount;
            }
        }
    }

    /**
     * Process enemy drops.
     *
     * @return void
     */
    private function handleItemDrops(): void
    {
        $totalKills = 1;

        if (isset($this->context['total_creatures'])) {
            $totalKills = $this->context['total_creatures'];
        }

        $lootingChance = $this->skillBonusQuery->skillBonus($this->character->skills->where('name', '=', 'Looting')->first());

        if ($totalKills <= 1) {
            $this->rollDropsForKill($lootingChance);

            return;
        }

        for ($killNumber = 0; $killNumber < $totalKills; $killNumber++) {
            $this->rollDropsForKill($lootingChance);

            $this->character = $this->character->refresh();
        }
    }

    /**
     * Roll the item drops for one kill and add any auto-sold drop rewards to the earned currencies.
     *
     * @param float $lootingChance
     * @return void
     */
    private function rollDropsForKill(float $lootingChance): void
    {
        $dropTotals = $this->weeklyBattleService->isWeeklyMonster($this->monster)
            ? $this->dropCheckService->process($this->character, $this->monster, $lootingChance, true)
            : $this->dropCheckService->process($this->character, $this->monster, $lootingChance);

        $this->addDropRewardTotals($dropTotals);
    }

    /**
     * Merge item-drop reward totals, such as auto-sold gold, into the earned currencies for the request.
     *
     * @param array $dropRewardTotals
     * @return void
     */
    private function addDropRewardTotals(array $dropRewardTotals): void
    {
        $autoSoldGold = $dropRewardTotals['auto_sold_gold'] ?? 0;

        if ($autoSoldGold <= 0) {
            return;
        }

        $this->earnedCurrencies['gold'] = ($this->earnedCurrencies['gold'] ?? 0) + $autoSoldGold;
    }

    /**
     * Handle weekly fight rewards, only when not exploring.
     *
     * @return void
     */
    private function handleWeeklyFightRewards(): void
    {
        if ($this->character->is_auto_battling) {
            return;
        }

        $this->character = $this->weeklyBattleService->handleMonsterDeath($this->character, $this->monster);
    }

    /**
     * Award the secondary class rank and item skill rewards for the kills.
     *
     * @return void
     */
    private function handleSecondaryRewards(): void
    {
        $totalKills = 1;

        if (isset($this->context['total_creatures'])) {
            $totalKills = $this->context['total_creatures'];
        }

        $resolvedAreaGemEffects = $this->sharedContext?->resolvedAreaGemEffects();
        $classRankGemBonus = $resolvedAreaGemEffects?->rewardEffect(AreaGemRewardEffect::CHARACTER_CLASS_RANK_XP_BONUS);
        $classSpecialtyGemBonus = $resolvedAreaGemEffects?->rewardEffect(AreaGemRewardEffect::CHARACTER_CLASS_SPECIALTY_XP_GAIN);

        $this->secondaryRewardService->handleSecondaryRewards($this->character, $totalKills, false, $classRankGemBonus, $classSpecialtyGemBonus);

        $secondaryRewardCalculationFailure = $this->secondaryRewardService->secondaryRewardCalculationFailure();

        if (! is_null($secondaryRewardCalculationFailure)) {
            throw $secondaryRewardCalculationFailure;
        }

        $this->character = $this->character->refresh();
    }

    /**
     * Handle event participation through the Events-owned battle participation contract.
     *
     * @return void
     */
    private function handleGlobalEventParticipation(): void
    {
        $totalKills = isset($this->context['total_creatures']) ? $this->context['total_creatures'] : 1;

        $this->battleGlobalEventParticipation->participate($this->character->id, $totalKills);

        $this->character = $this->character->refresh();
    }
}
