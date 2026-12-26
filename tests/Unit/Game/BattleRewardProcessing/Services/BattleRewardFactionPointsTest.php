<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Services;

use App\Flare\Models\Character;
use App\Flare\Models\Faction;
use App\Flare\Models\Monster;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Services\BattleRewardService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use App\Game\Core\Values\FactionLevel;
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

    public function test_a_single_kill_awards_the_faction_points_for_the_faction_level(): void
    {
        $request = $this->createBattleRewardRequestWithOnlyPendingStep($this->character, $this->monster, [], BattleRewardStepName::FACTION_POINTS);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, resolve(BattleRewardSharedContextService::class)->build($request, $this->character, $this->monster));

        $this->assertSame(FactionLevel::gatPointsPerLevel($this->faction->current_level), $this->faction->refresh()->current_points);
    }

    public function test_an_auto_battling_single_kill_awards_no_faction_points(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'started_at' => now()->subMinute(),
            'completed_at' => now()->addHour(),
        ]);
        $request = $this->createBattleRewardRequestWithOnlyPendingStep($this->character->refresh(), $this->monster, [], BattleRewardStepName::FACTION_POINTS);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, resolve(BattleRewardSharedContextService::class)->build($request, $this->character->refresh(), $this->monster));

        $this->assertSame(0, $this->faction->refresh()->current_points);
    }

    public function test_a_batch_awards_the_batch_faction_points(): void
    {
        $request = $this->createBattleRewardRequestWithOnlyPendingStep($this->character, $this->monster, ['total_faction_points' => 7], BattleRewardStepName::FACTION_POINTS);

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, resolve(BattleRewardSharedContextService::class)->build($request, $this->character, $this->monster));

        $this->assertSame(7, $this->faction->refresh()->current_points);
    }

    public function test_a_battle_request_for_a_missing_monster_runs_none_of_its_steps(): void
    {
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'handler_payload' => ['monster_id' => 999999, 'context' => []],
        ]);
        $step = $this->createCharacterBattleRewardRequestStep([
            'character_battle_reward_request_id' => $request->id,
            'character_id' => $this->character->id,
            'step_name' => BattleRewardStepName::FACTION_POINTS,
        ]);

        $result = resolve(BattleRewardService::class)->processLedgerAwareRewards($request);

        $this->assertTrue($result->successful());
        $this->assertSame(BattleRewardStepStatus::PENDING, $step->refresh()->status);
        $this->assertSame(0, $this->faction->refresh()->current_points);
    }

    public function test_a_faction_loyalty_request_runs_its_steps_without_a_monster(): void
    {
        $goldBefore = $this->character->gold;
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $this->character->id,
            'source_type' => BattleRewardRequestSourceType::FACTION_LOYALTY,
            'handler_payload' => ['gold_amount' => 10],
        ]);
        $step = $this->createCharacterBattleRewardRequestStep([
            'character_battle_reward_request_id' => $request->id,
            'character_id' => $this->character->id,
            'step_name' => BattleRewardStepName::FACTION_LOYALTY_CURRENCIES,
        ]);

        $result = resolve(BattleRewardService::class)->processLedgerAwareRewards($request);

        $this->assertTrue($result->successful());
        $this->assertSame(BattleRewardStepStatus::COMPLETED, $step->refresh()->status);
        $this->assertSame($goldBefore + 10, $this->character->refresh()->gold);
    }
}
