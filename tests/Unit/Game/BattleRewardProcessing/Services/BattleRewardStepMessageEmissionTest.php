<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Services;

use App\Flare\Models\CharacterBattleRewardRequestMessage;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepStatus;
use App\Game\BattleRewardProcessing\Events\BattleRewardProgressionUpdated;
use App\Game\BattleRewardProcessing\Services\BattleRewardLedgerService;
use App\Game\BattleRewardProcessing\Services\BattleRewardService;
use App\Game\BattleRewardProcessing\Services\BattleRewardSharedContextService;
use App\Game\BattleRewardProcessing\Services\BattleRewardStepPlanService;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterBattleReward;
use Tests\Traits\CreateGameMapGemParamter;
use Tests\Traits\CreateGem;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateMonster;

class BattleRewardStepMessageEmissionTest extends TestCase
{
    use CreateCharacterBattleReward, CreateGameMapGemParamter, CreateGem, CreateItem, CreateMonster, RefreshDatabase;

    private ?CharacterFactory $characterFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createItem(['type' => 'weapon', 'skill_level_required' => 0]);
        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
    }

    public function test_the_first_guide_quest_bonus_message_is_stored_with_its_reward_request(): void
    {
        $character = $this->characterFactory->getCharacter();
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

    public function test_each_step_emits_its_messages_before_later_steps_run(): void
    {
        $character = $this->characterFactory->createSessionForCharacter()->getCharacter();
        $character->user->update(['guide_enabled' => false, 'show_gold_per_kill' => true]);
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id, 'gold' => 10, 'xp' => 2, 'max_level' => 25]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => []],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $character->refresh(), $monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));
        $xpStepStatusAtFirstEmit = null;
        Event::listen(ServerMessageEvent::class, function () use (&$xpStepStatusAtFirstEmit, $request): void {
            $xpStepStatusAtFirstEmit ??= $request->steps()->where('step_name', BattleRewardStepName::XP)->firstOrFail()->status;
        });

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $messages = CharacterBattleRewardRequestMessage::where('character_battle_reward_request_id', $request->id)->get();
        $this->assertGreaterThan(0, $messages->count());
        $this->assertSame(0, $messages->whereNull('emitted_at')->count());
        $this->assertSame(BattleRewardStepStatus::PENDING, $xpStepStatusAtFirstEmit);
    }

    public function test_an_xp_calculation_beyond_the_integer_range_fails_the_xp_step(): void
    {
        $character = $this->characterFactory->getCharacter();
        $character->update(['level' => 5]);
        $character->user->update(['guide_enabled' => false]);
        $gameMap = $character->map->gameMap;
        $monster = $this->createMonster(['game_map_id' => $gameMap->id, 'xp' => 9_000_000_000_000_000_000, 'max_level' => 999]);
        $profile = $this->createGameMapGemParamter(['game_map_id' => $gameMap->id]);
        $gem = $this->createMapGeneratedGem($profile, ['monster_xp_increase' => 1.0]);
        $profile->update(['rolled_gem_id' => $gem->id]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => []],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $character->refresh(), $monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));

        $result = resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $this->assertFalse($result->successful());
        $this->assertSame(BattleRewardStepStatus::FAILED, $request->steps()->where('step_name', BattleRewardStepName::XP)->firstOrFail()->status);
    }

    public function test_a_level_up_message_follows_its_progression_snapshot_during_processing(): void
    {
        $character = $this->characterFactory->getCharacter();
        $character->update(['level' => 1, 'xp' => 90, 'xp_next' => 100, 'xp_penalty' => 0]);
        $character->user->update(['guide_enabled' => false]);
        $monster = $this->createMonster(['game_map_id' => $character->map->game_map_id, 'xp' => 20, 'max_level' => 999]);
        $request = $this->createCharacterBattleRewardRequest([
            'character_id' => $character->id,
            'handler_payload' => ['monster_id' => $monster->id, 'context' => []],
        ]);
        $sharedContext = resolve(BattleRewardSharedContextService::class)->build($request, $character->refresh(), $monster);
        resolve(BattleRewardLedgerService::class)->ensureSteps($request, resolve(BattleRewardStepPlanService::class)->planBattleLike($request, $sharedContext));
        $emitted = [];
        Event::listen(BattleRewardProgressionUpdated::class, function (BattleRewardProgressionUpdated $event) use (&$emitted): void {
            $emitted[] = 'progression: '.$event->level;
        });
        Event::listen(ServerMessageEvent::class, function (ServerMessageEvent $event) use (&$emitted): void {
            $emitted[] = 'message: '.$event->message;
        });

        resolve(BattleRewardService::class)->processLedgerAwareRewards($request, $sharedContext);

        $levelUpIndex = array_search('message: You are now level: 2!', $emitted, true);
        $this->assertIsInt($levelUpIndex);
        $this->assertSame('progression: 2', $emitted[$levelUpIndex - 1] ?? null);
    }
}
