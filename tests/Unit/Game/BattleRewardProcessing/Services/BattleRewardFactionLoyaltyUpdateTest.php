<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Services;

use App\Flare\Models\Character;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Services\BattleRewardLedgerService;
use App\Game\BattleRewardProcessing\Services\BattleRewardService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use App\Game\BattleRewardProcessing\Services\BattleRewardStepPlanService;
use App\Game\Factions\FactionLoyalty\Events\FactionLoyaltyUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\Setup\FactionLoyalty\FactionLoyaltyFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterBattleReward;
use Tests\Traits\CreateMonster;

class BattleRewardFactionLoyaltyUpdateTest extends TestCase
{
    use CreateCharacterBattleReward, CreateMonster, RefreshDatabase;

    private ?Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([FactionLoyaltyUpdate::class]);

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
    }

    protected function tearDown(): void
    {
        $this->character = null;

        parent::tearDown();
    }

    public function test_reward_for_a_pledged_character_sends_the_faction_loyalty_update(): void
    {
        $character = (new FactionLoyaltyFactory)->setUp($this->character)->getCharacter();
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => []],
        ]);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, resolve(BattleRewardSharedContextService::class)->build($request, $character, $monster)));
        $request->steps()->where('step_name', '!=', BattleRewardStepName::FACTION_LOYALTY_BOUNTY)->update(['status' => BattleRewardStepStatus::COMPLETED]);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, resolve(BattleRewardSharedContextService::class)->build($request, $character, $monster));

        Event::assertDispatched(FactionLoyaltyUpdate::class, fn (FactionLoyaltyUpdate $event): bool => $event->factionLoyalty['status'] === 200);
    }

    public function test_reward_for_an_unpledged_character_sends_no_faction_loyalty_update(): void
    {
        $character = $this->character;
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => []],
        ]);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, resolve(BattleRewardSharedContextService::class)->build($request, $character, $monster)));
        $request->steps()->where('step_name', '!=', BattleRewardStepName::FACTION_LOYALTY_BOUNTY)->update(['status' => BattleRewardStepStatus::COMPLETED]);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, resolve(BattleRewardSharedContextService::class)->build($request, $character, $monster));

        Event::assertNotDispatched(FactionLoyaltyUpdate::class);
        $this->assertSame(BattleRewardStepStatus::COMPLETED, $request->steps()->where('step_name', BattleRewardStepName::FACTION_LOYALTY_BOUNTY)->firstOrFail()->status);
    }
}
