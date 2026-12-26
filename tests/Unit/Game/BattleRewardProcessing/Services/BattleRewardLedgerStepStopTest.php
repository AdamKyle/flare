<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Services;

use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Services\BattleRewardService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterBattleReward;
use Tests\Traits\CreateMonster;

class BattleRewardLedgerStepStopTest extends TestCase
{
    use CreateCharacterBattleReward, CreateMonster, RefreshDatabase;

    public function test_ledger_reward_processing_leaves_the_final_player_updates_step_for_the_presentation_queue(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $request = $this->createBattleRewardRequestWithOnlyPendingStep($character, $monster, [], BattleRewardStepName::FINAL_PLAYER_UPDATES);

        $result = resolve(BattleRewardService::class)->processLedgerAwareRewards($request, resolve(BattleRewardSharedContextService::class)->build($request, $character, $monster));

        $this->assertTrue($result->successful());
        $this->assertSame(
            BattleRewardStepStatus::PENDING,
            $request->steps()->where('step_name', BattleRewardStepName::FINAL_PLAYER_UPDATES)->first()->status,
        );
    }
}
