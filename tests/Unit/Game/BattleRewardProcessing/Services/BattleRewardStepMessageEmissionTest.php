<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Services;

use App\Flare\Models\CharacterBattleRewardRequestMessage;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Services\BattleRewardLedgerService;
use App\Game\BattleRewardProcessing\Services\BattleRewardService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use App\Game\BattleRewardProcessing\Services\BattleRewardStepPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterBattleReward;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateMonster;

class BattleRewardStepMessageEmissionTest extends TestCase
{
    use CreateCharacterBattleReward, CreateItem, CreateMonster, RefreshDatabase;

    public function test_the_first_guide_quest_bonus_message_is_stored_with_its_reward_request(): void
    {
        $this->createItem(['type' => 'weapon', 'skill_level_required' => 0]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $character->update(['level' => 1]);
        $character->user->update(['guide_enabled' => true]);
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id, 'xp' => 2, 'max_level' => 25]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => []],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $character->refresh(), $monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $this->assertSame(1, CharacterBattleRewardRequestMessage::where('character_battle_reward_request_id', $request->id)
            ->where('step_name', BattleRewardStepName::XP)
            ->where('message', 'Rewarded an extra 10XP while doing the first guide quest. This bonus will end after you reach level 2.')
            ->count());
    }
}
