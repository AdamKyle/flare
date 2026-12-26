<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Services;

use App\Flare\Models\Character;
use App\Flare\Models\Faction;
use App\Flare\Models\Monster;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Services\BattleRewardLedgerService;
use App\Game\BattleRewardProcessing\Services\BattleRewardService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use App\Game\BattleRewardProcessing\Services\BattleRewardStepPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateCharacterBattleReward;
use Tests\Traits\CreateFaction;
use Tests\Traits\CreateMonster;

class BattleRewardFactionPointsTest extends TestCase
{
    use CreateCharacterAutomation, CreateCharacterBattleReward, CreateFaction, CreateMonster, RefreshDatabase;

    private ?Character $character;

    private ?Monster $monster;

    private ?Faction $faction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->character->user->update(['guide_enabled' => false]);
        $this->monster = $this->createMonster(['game_map_id' => $this->character->map->game_map_id]);
        $this->faction = $this->createFaction([
            'character_id' => $this->character->id,
            'game_map_id' => $this->character->map->game_map_id,
            'current_points' => 0,
            'points_needed' => 100000,
        ]);
    }

    protected function tearDown(): void
    {
        $this->character = null;
        $this->monster = null;
        $this->faction = null;

        parent::tearDown();
    }

    public function test_a_single_kill_awards_faction_points(): void
    {
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'handler_payload' => ['monster_id' => $this->monster->id, 'context' => []],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $this->character, $this->monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));
        $request->steps()->where('step_name', '!=', BattleRewardStepName::FACTION_POINTS)->update(['status' => BattleRewardStepStatus::COMPLETED]);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $this->assertGreaterThan(0, $this->faction->refresh()->current_points);
    }

    public function test_an_auto_battling_single_kill_awards_no_faction_points(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'started_at' => now()->subMinute(),
            'completed_at' => now()->addHour(),
        ]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'handler_payload' => ['monster_id' => $this->monster->id, 'context' => []],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $this->character->refresh(), $this->monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));
        $request->steps()->where('step_name', '!=', BattleRewardStepName::FACTION_POINTS)->update(['status' => BattleRewardStepStatus::COMPLETED]);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $this->assertSame(0, $this->faction->refresh()->current_points);
    }

    public function test_a_batch_awards_the_batch_faction_points(): void
    {
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'handler_payload' => ['monster_id' => $this->monster->id, 'context' => ['total_faction_points' => 7]],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $this->character, $this->monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));
        $request->steps()->where('step_name', '!=', BattleRewardStepName::FACTION_POINTS)->update(['status' => BattleRewardStepStatus::COMPLETED]);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $this->assertSame(7, $this->faction->refresh()->current_points);
    }

    public function test_a_battle_request_for_a_missing_monster_succeeds_without_rewards(): void
    {
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'handler_payload' => ['monster_id' => 999999, 'context' => []],
        ]);

        $result = resolve(BattleRewardService::class)->processLedgerAwareRewards($request);

        $this->assertTrue($result->successful());
        $this->assertSame(0, $this->faction->refresh()->current_points);
    }

    public function test_a_faction_loyalty_request_with_no_steps_left_succeeds_without_faction_points(): void
    {
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'source_type' => BattleRewardRequestSourceType::FACTION_LOYALTY,
            'handler_payload' => [],
        ]);

        $result = resolve(BattleRewardService::class)->processLedgerAwareRewards($request);

        $this->assertTrue($result->successful());
        $this->assertSame(0, $this->faction->refresh()->current_points);
    }
}
