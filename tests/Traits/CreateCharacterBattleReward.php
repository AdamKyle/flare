<?php

namespace Tests\Traits;

use App\Flare\Models\Character;
use App\Flare\Models\CharacterBattleRewardQueueState;
use App\Flare\Models\CharacterBattleRewardRequest;
use App\Flare\Models\CharacterBattleRewardRequestMessage;
use App\Flare\Models\CharacterBattleRewardRequestStep;
use App\Flare\Models\Monster;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Services\BattleRewardLedgerService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use App\Game\BattleRewardProcessing\Services\BattleRewardStepPlanService;
use Tests\Setup\Character\CharacterFactory;

trait CreateCharacterBattleReward
{
    /**
     * Create a battle reward queue state.
     *
     * @param array $options
     * @return CharacterBattleRewardQueueState
     */
    public function createCharacterBattleRewardQueueState(array $options = []): CharacterBattleRewardQueueState
    {
        return CharacterBattleRewardQueueState::factory()->create($options);
    }

    /**
     * Create a battle reward request, for a new character when none is given.
     *
     * @param array $options
     * @return CharacterBattleRewardRequest
     */
    public function createCharacterBattleRewardRequest(array $options = []): CharacterBattleRewardRequest
    {
        if (! array_key_exists('character_id', $options)) {
            $options['character_id'] = (new CharacterFactory)->createBaseCharacter()->getCharacter()->id;
        }

        return CharacterBattleRewardRequest::factory()->create($options);
    }

    /**
     * Create a battle reward request step.
     *
     * @param array $options
     * @return CharacterBattleRewardRequestStep
     */
    public function createCharacterBattleRewardRequestStep(array $options = []): CharacterBattleRewardRequestStep
    {
        return CharacterBattleRewardRequestStep::factory()->create($options);
    }

    /**
     * Create a battle reward request message.
     *
     * @param array $options
     * @return CharacterBattleRewardRequestMessage
     */
    public function createCharacterBattleRewardRequestMessage(array $options = []): CharacterBattleRewardRequestMessage
    {
        return CharacterBattleRewardRequestMessage::factory()->create($options);
    }

    /**
     * Create a battle reward request with its planned steps, every step completed except the given one.
     *
     * @param Character $character
     * @param Monster $monster
     * @param array $context
     * @param BattleRewardStepName $pendingStep
     * @return CharacterBattleRewardRequest
     */
    public function createBattleRewardRequestWithOnlyPendingStep(Character $character, Monster $monster, array $context, BattleRewardStepName $pendingStep): CharacterBattleRewardRequest
    {
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => $context],
        ]);

        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $character, $monster);

        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));

        $request->steps()->where('step_name', '!=', $pendingStep)->update(['status' => BattleRewardStepStatus::COMPLETED]);

        return $request;
    }
}
