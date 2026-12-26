<?php

namespace Tests\Unit\Game\Battle\Handlers;

use App\Flare\Models\BatchCrafting;
use App\Flare\Models\CharacterBattleRewardRequest;
use App\Flare\Models\WeeklyMonsterFight;
use App\Game\Automation\BatchCrafting\Enums\BatchCraftingEndReason;
use App\Game\Battle\Events\AttackTimeOutEvent;
use App\Game\Battle\Handlers\BattleEventHandler;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestPriority;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Jobs\ProcessCharacterBattleRewardQueue;
use App\Game\Maps\Values\LocationType;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateBatchCrafting;
use Tests\Traits\CreateMonster;

class BattleEventHandlerTest extends TestCase
{
    use CreateBatchCrafting, CreateMonster, RefreshDatabase;

    public function test_weekly_monster_death_claims_the_weekly_fight_and_enqueues_the_battle_reward(): void
    {
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster(['only_for_location_type' => LocationType::ALCHEMY_CHURCH->value]);

        resolve(BattleEventHandler::class)->processMonsterDeath($character->id, $monster->id);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)->first();

        $this->assertTrue(WeeklyMonsterFight::where('character_id', $character->id)->where('monster_id', $monster->id)->first()->monster_was_killed);
        $this->assertSame(BattleRewardRequestSourceType::BATTLE, $request->source_type);
        $this->assertStringStartsWith('battle:'.$character->id.':'.$monster->id.':', $request->source_id);
        $this->assertEquals(['character_id' => $character->id, 'monster_id' => $monster->id, 'context' => []], $request->handler_payload);
    }

    public function test_weekly_monster_death_in_exploration_claims_the_weekly_fight_and_enqueues_the_exploration_reward(): void
    {
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster(['only_for_location_type' => LocationType::ALCHEMY_CHURCH->value]);

        resolve(BattleEventHandler::class)->processMonsterDeath($character->id, $monster->id, ['exploration_log_id' => 30], BattleRewardRequestSourceType::EXPLORATION);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)->first();

        $this->assertTrue(WeeklyMonsterFight::where('character_id', $character->id)->where('monster_id', $monster->id)->first()->monster_was_killed);
        $this->assertSame(BattleRewardRequestSourceType::EXPLORATION, $request->source_type);
        $this->assertStringStartsWith('exploration:'.$character->id.':30:'.$monster->id.':', $request->source_id);
    }

    public function test_battle_reward_uses_second_priority_and_preserves_payload_without_a_weekly_claim(): void
    {
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster();

        resolve(BattleEventHandler::class)->processMonsterDeath($character->id, $monster->id, ['attack_type' => 'attack']);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)->first();

        $this->assertSame(BattleRewardRequestPriority::SECOND, $request->priority);
        $this->assertEquals(['character_id' => $character->id, 'monster_id' => $monster->id, 'context' => ['attack_type' => 'attack']], $request->handler_payload);
        $this->assertSame(0, WeeklyMonsterFight::where('character_id', $character->id)->count());
        Queue::assertPushed(ProcessCharacterBattleRewardQueue::class);
    }

    public function test_exploration_reward_uses_second_priority(): void
    {
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster();

        resolve(BattleEventHandler::class)->processMonsterDeath($character->id, $monster->id, ['exploration_log_id' => 30], BattleRewardRequestSourceType::EXPLORATION);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)->first();

        $this->assertSame(BattleRewardRequestPriority::SECOND, $request->priority);
        $this->assertSame(['exploration_log_id' => 30], $request->handler_payload['context']);
    }

    public function test_explicit_automation_source_is_used_for_the_enqueued_request(): void
    {
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $monster = $this->createMonster();

        resolve(BattleEventHandler::class)->processMonsterDeath($character->id, $monster->id, [], BattleRewardRequestSourceType::AUTOMATION);

        $this->assertSame(
            BattleRewardRequestSourceType::AUTOMATION,
            CharacterBattleRewardRequest::where('character_id', $character->id)->first()->source_type,
        );
    }

    public function test_process_dead_character_ends_batch_crafting(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'disposition' => 'destroy',
            'progress' => [
                'craft_mode' => 'specific_item',
                'specific_crafting_type' => 'dagger',
                'specific_item_id' => 1,
                'craft_amount' => 1,
                'craft_specific_count' => 0,
                'scheduled_for' => null,
                'processing_started_at' => null,
                'gold_spent_total' => 0,
                'gold_gained_total' => 0,
                'chart_points' => [],
            ],
        ]);

        resolve(BattleEventHandler::class)->processDeadCharacter($character);

        $this->assertSame(BatchCraftingEndReason::DIED->value, BatchCrafting::where('character_id', $character->id)->first()->ended_reason);
    }

    public function test_process_dead_character_sends_revive_message_once_across_repeated_calls(): void
    {
        Event::fake([ServerMessageEvent::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $battleEventHandler = resolve(BattleEventHandler::class);

        $battleEventHandler->processDeadCharacter($character);
        $battleEventHandler->processDeadCharacter($character->refresh());

        Event::assertDispatchedTimes(ServerMessageEvent::class, 1);
    }

    public function test_process_dead_character_runs_death_only_side_effects_only_once_across_repeated_calls(): void
    {
        Event::fake([AttackTimeOutEvent::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        $battleEventHandler = resolve(BattleEventHandler::class);

        $battleEventHandler->processDeadCharacter($character);
        $battleEventHandler->processDeadCharacter($character->refresh());

        $this->assertTrue($character->refresh()->is_dead);
        Event::assertDispatchedTimes(AttackTimeOutEvent::class, 1);
    }
}
