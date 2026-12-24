<?php

namespace Tests\Unit\Game\BattleRewardProcessing\Handlers;

use App\Flare\Models\CharacterBattleRewardRequest;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestSourceType;
use App\Game\BattleRewardProcessing\Handlers\FactionLoyaltyBountyHandler;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Events\Values\EventType;
use App\Game\Maps\Values\MapName;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateEvent;
use Tests\Traits\CreateFactionLoyalty;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateMonster;
use Tests\Traits\CreateNpc;

class FactionLoyaltyBountyHandlerTest extends TestCase
{
    use CreateEvent, CreateFactionLoyalty, CreateItem, CreateMonster, CreateNpc, RefreshDatabase;

    private ?FactionLoyaltyBountyHandler $factionLoyaltyBountyHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->factionLoyaltyBountyHandler = resolve(FactionLoyaltyBountyHandler::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->factionLoyaltyBountyHandler = null;
    }

    public function test_does_not_handle_bounty_when_automation_is_running()
    {

        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation()
            ->assignAutomation([
                'monster_id' => $monster->id,
            ])
            ->getCharacter();
        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $this->factionLoyaltyBountyHandler->handleBounty($character, $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);
    }

    public function test_does_not_handle_bounty_when_character_is_not_pledged_to_a_faction()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => false,
        ]);

        $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);
    }

    public function test_does_not_handle_bounty_when_character_is_not_helping_an_npc()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1000,
            'currently_helping' => false,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);
    }

    public function test_does_not_update_loyalty_tasks_when_no_bounty_task_found()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1000,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [['sample' => 'key']],
        ]);

        $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);
    }

    public function test_does_not_update_loyalty_tasks_when_player_is_not_on_the_same_map()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1000,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [['sample' => 'key']],
        ]);

        $character->map()->update([
            'game_map_id' => $this->createGameMap([
                'name' => MapName::DELUSIONAL_MEMORIES->value,
            ])->id,
        ]);

        $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);
    }

    public function test_does_not_handle_bounty_when_monster_is_not_apart_of_the_bounty_list()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1000,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => 'sample',
                'monster_id' => 99999,
                'required_amount' => rand(10, 50),
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);

        $this->assertEquals(0, $character->factionLoyalties->first()->factionLoyaltyNpcs->first()->factionLoyaltyNpcTasks->fame_tasks[0]['current_amount']);
    }

    public function test_updates_the_current_amount_on_a_bounty_but_does_not_level_up_the_fame()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1000,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);

        $this->assertEquals(1, $character->factionLoyalties->first()
            ->factionLoyaltyNpcs
            ->first()
            ->factionLoyaltyNpcTasks
            ->fame_tasks[0]['current_amount']
        );
    }

    public function test_updates_the_current_amount_on_a_bounty_but_does_not_level_up_the_fame_during_the_weekly_event()
    {
        $monster = $this->createMonster();

        $this->createEvent([
            'type' => EventType::WEEKLY_FACTION_LOYALTY_EVENT,
        ]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1000,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);

        $this->assertEquals(2, $character->factionLoyalties->first()
            ->factionLoyaltyNpcs
            ->first()
            ->factionLoyaltyNpcTasks
            ->fame_tasks[0]['current_amount']
        );
    }

    public function test_level_up_fame()
    {
        $monster = $this->createMonster();

        $this->createMonster(['game_map_id' => $monster->game_map_id]);
        $this->createMonster(['game_map_id' => $monster->game_map_id]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $character->update(['gold' => 0, 'gold_dust' => 0, 'shards' => 0]);

        Queue::fake();

        $this->createItem(['crafting_type' => 'weapon', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'armour', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'ring', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'spell', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $this->assertEquals(2, $character->factionLoyalties->first()->factionLoyaltyNpcs->first()->current_level);
        $this->assertEquals(0, $character->gold);
        $this->assertEquals(0, $character->gold_dust);
        $this->assertEquals(0, $character->shards);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)
            ->where('source_type', BattleRewardRequestSourceType::FACTION_LOYALTY)
            ->first();

        $this->assertNotNull($request);
        $this->assertEquals(1_000_000, $request->handler_payload['gold_amount']);
    }

    public function test_level_up_fame_during_the_weekly_event()
    {
        $monster = $this->createMonster();

        $this->createEvent([
            'type' => EventType::WEEKLY_FACTION_LOYALTY_EVENT,
        ]);

        $this->createMonster(['game_map_id' => $monster->game_map_id]);
        $this->createMonster(['game_map_id' => $monster->game_map_id]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $character->update(['gold' => 0, 'gold_dust' => 0, 'shards' => 0]);

        Queue::fake();

        $this->createItem(['crafting_type' => 'weapon', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'armour', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'ring', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'spell', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $this->assertEquals(2, $character->factionLoyalties->first()->factionLoyaltyNpcs->first()->current_level);
        $this->assertEquals(0, $character->gold);
        $this->assertEquals(0, $character->gold_dust);
        $this->assertEquals(0, $character->shards);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)
            ->where('source_type', BattleRewardRequestSourceType::FACTION_LOYALTY)
            ->first();

        $this->assertNotNull($request);
        $this->assertEquals(1_000_000, $request->handler_payload['gold_amount']);
    }

    public function test_do_not_give_more_currencies_then_max_allowed()
    {
        $monster = $this->createMonster();

        $this->createMonster(['game_map_id' => $monster->game_map_id]);
        $this->createMonster(['game_map_id' => $monster->game_map_id]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $character->update([
            'gold' => CurrencyLimit::MAX_GOLD,
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        Queue::fake();

        $this->createItem(['crafting_type' => 'weapon', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'armour', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'ring', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'spell', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $this->assertEquals(2, $character->factionLoyalties->first()->factionLoyaltyNpcs->first()->current_level);
        $this->assertEquals(CurrencyLimit::MAX_GOLD, $character->gold);
        $this->assertEquals(CurrencyLimit::MAX_GOLD_DUST, $character->gold_dust);
        $this->assertEquals(CurrencyLimit::MAX_SHARDS, $character->shards);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)
            ->where('source_type', BattleRewardRequestSourceType::FACTION_LOYALTY)
            ->first();

        $this->assertNotNull($request);
        $this->assertEquals(1_000_000, $request->handler_payload['gold_amount']);
    }

    public function test_do_not_assign_tasks_for_max_level_fame()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $character->update([
            'gold' => CurrencyLimit::MAX_GOLD,
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        Queue::fake();

        $this->createItem(['crafting_type' => 'weapon', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'armour', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'ring', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'spell', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 24,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $this->assertEquals(25, $character->factionLoyalties->first()->factionLoyaltyNpcs->first()->current_level);
        $this->assertEquals(CurrencyLimit::MAX_GOLD, $character->gold);
        $this->assertEquals(CurrencyLimit::MAX_GOLD_DUST, $character->gold_dust);
        $this->assertEquals(CurrencyLimit::MAX_SHARDS, $character->shards);
        $this->assertCount(0, $character->factionLoyalties()->first()->factionLoyaltyNpcs->first()->factionLoyaltyNpcTasks->fame_tasks);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)
            ->where('source_type', BattleRewardRequestSourceType::FACTION_LOYALTY)
            ->first();

        $this->assertNotNull($request);
        $this->assertEquals(24_000_000, $request->handler_payload['gold_amount']);
    }

    public function test_cannot_level_fame_any_more()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $character->update([
            'gold' => 0,
            'gold_dust' => 0,
            'shards' => 0,
        ]);

        $character = $character->refresh();

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $this->createItem([
            'crafting_type' => 'weapon',
            'skill_level_required' => 1,
            'skill_level_trivial' => 50,
        ]);

        $this->createItem([
            'crafting_type' => 'armour',
            'skill_level_required' => 1,
            'skill_level_trivial' => 50,
        ]);

        $this->createItem([
            'crafting_type' => 'ring',
            'skill_level_required' => 1,
            'skill_level_trivial' => 50,
        ]);

        $this->createItem([
            'crafting_type' => 'spell',
            'skill_level_required' => 1,
            'skill_level_trivial' => 50,
        ]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 25,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);

        $this->assertEquals(25, $character->factionLoyalties->first()->factionLoyaltyNpcs->first()->current_level);
        $this->assertEquals(0, $character->gold);
        $this->assertEquals(0, $character->gold_dust);
        $this->assertEquals(0, $character->shards);
    }

    public function test_does_not_handle_bounty_when_character_has_no_faction_for_monster_map()
    {
        $purgatoryMap = $this->createGameMap([
            'name' => MapName::PURGATORY->value,
        ]);

        $monster = $this->createMonster([
            'game_map_id' => $purgatoryMap->id,
        ]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $purgatoryMap)
            ->getCharacter();

        $character = $character->refresh();

        $initialGold = $character->gold;
        $initialGoldDust = $character->gold_dust;
        $initialShards = $character->shards;
        $initialXp = $character->xp;
        $initialLevel = $character->level;
        $initialXpNext = $character->xp_next;
        $initialMapId = $character->map->game_map_id;

        Event::fake([ServerMessageEvent::class, UpdateCharacterBaseDetailsEvent::class]);

        $result = $this->factionLoyaltyBountyHandler->handleBounty($character, $monster);

        $character = $character->refresh();

        $this->assertEquals($character->id, $result->id);
        $this->assertEquals($initialGold, $character->gold);
        $this->assertEquals($initialGoldDust, $character->gold_dust);
        $this->assertEquals($initialShards, $character->shards);
        $this->assertEquals($initialXp, $character->xp);
        $this->assertEquals($initialLevel, $character->level);
        $this->assertEquals($initialXpNext, $character->xp_next);
        $this->assertEquals($initialMapId, $character->map->game_map_id);

        Event::assertNotDispatched(ServerMessageEvent::class);
        Event::assertNotDispatched(UpdateCharacterBaseDetailsEvent::class);
    }

    public function test_gives_thousand_xp_when_npc_current_level_is_zero()
    {
        $monster = $this->createMonster();

        $this->createMonster(['game_map_id' => $monster->game_map_id]);
        $this->createMonster(['game_map_id' => $monster->game_map_id]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $character->update(['xp' => 0, 'xp_next' => 999999999, 'gold' => 0, 'gold_dust' => 0, 'shards' => 0]);

        $character = $character->refresh();

        Queue::fake();

        $this->createItem(['crafting_type' => 'weapon', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'armour', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'ring', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'spell', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 0,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $this->assertEquals(0, $character->refresh()->xp);

        $request = CharacterBattleRewardRequest::where('character_id', $character->id)
            ->where('source_type', BattleRewardRequestSourceType::FACTION_LOYALTY)
            ->first();

        $this->assertNotNull($request);
        $this->assertEquals(1000, $request->handler_payload['xp_amount']);
    }

    public function test_multiple_fame_levels_enqueue_one_request_per_level()
    {
        $monster = $this->createMonster();

        $this->createMonster(['game_map_id' => $monster->game_map_id]);
        $this->createMonster(['game_map_id' => $monster->game_map_id]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        Queue::fake();

        $this->createItem(['crafting_type' => 'weapon', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'armour', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'ring', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);
        $this->createItem(['crafting_type' => 'spell', 'skill_level_required' => 1, 'skill_level_trivial' => 50]);

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc();

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 1,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => rand(10, 50),
                'current_amount' => 200000,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $npcAfterFirstLevel = $character->refresh()->factionLoyalties->first()->factionLoyaltyNpcs->first();
        $npcAfterFirstLevel->factionLoyaltyNpcTasks->update([
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => 1,
                'current_amount' => 200000,
            ]],
        ]);
        $npcAfterFirstLevel->update(['next_level_fame' => 1]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster);

        $this->assertCount(2, CharacterBattleRewardRequest::where('character_id', $character->id)
            ->where('source_type', BattleRewardRequestSourceType::FACTION_LOYALTY)
            ->get()
        );
    }

    public function test_weekly_event_running_kill_count_fifteen_marks_bounty_complete()
    {
        $monster = $this->createMonster();

        $this->createEvent([
            'type' => EventType::WEEKLY_FACTION_LOYALTY_EVENT,
        ]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->where('game_map_id', $monster->game_map_id)->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc([
            'game_map_id' => $monster->game_map_id,
        ]);

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 999999999,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => 25,
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster, 15);

        $task = $character->factionLoyalties->first()
            ->factionLoyaltyNpcs
            ->first()
            ->factionLoyaltyNpcTasks
            ->fame_tasks[0];

        $this->assertEquals(25, $task['current_amount']);
        $this->assertEquals(25, $task['required_amount']);
    }

    public function test_no_weekly_event_kill_count_twenty_five_marks_bounty_complete()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->where('game_map_id', $monster->game_map_id)->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc([
            'game_map_id' => $monster->game_map_id,
        ]);

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 999999999,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => 25,
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster, 25);

        $task = $character->factionLoyalties->first()
            ->factionLoyaltyNpcs
            ->first()
            ->factionLoyaltyNpcTasks
            ->fame_tasks[0];

        $this->assertEquals(25, $task['current_amount']);
        $this->assertEquals(25, $task['required_amount']);
    }

    public function test_no_weekly_event_kill_count_five_has_left_over()
    {
        $monster = $this->createMonster();

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->where('game_map_id', $monster->game_map_id)->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc([
            'game_map_id' => $monster->game_map_id,
        ]);

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 999999999,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => 25,
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster, 5);

        $task = $character->factionLoyalties->first()
            ->factionLoyaltyNpcs
            ->first()
            ->factionLoyaltyNpcTasks
            ->fame_tasks[0];

        $this->assertEquals(5, $task['current_amount']);
        $this->assertEquals(20, $task['required_amount'] - $task['current_amount']);
    }

    public function test_weekly_event_running_kill_count_five_has_left_over_and_total_is_ten()
    {
        $monster = $this->createMonster();

        $this->createEvent([
            'type' => EventType::WEEKLY_FACTION_LOYALTY_EVENT,
        ]);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->givePlayerLocation(16, 16, $monster->gameMap)
            ->assignFactionSystem()
            ->getCharacter();

        $factionLoyalty = $this->createFactionLoyalty([
            'character_id' => $character->id,
            'faction_id' => $character->factions->where('game_map_id', $monster->game_map_id)->first(),
            'is_pledged' => true,
        ]);

        $npc = $this->createNpc([
            'game_map_id' => $monster->game_map_id,
        ]);

        $factionLoyaltyNpc = $this->createFactionLoyaltyNpc([
            'faction_loyalty_id' => $factionLoyalty->id,
            'npc_id' => $npc->id,
            'current_level' => 1,
            'max_level' => 25,
            'next_level_fame' => 999999999,
            'currently_helping' => true,
            'kingdom_item_defence_bonus' => 0.002,
        ]);

        $this->createFactionLoyaltyNpcTask([
            'faction_loyalty_id' => $factionLoyalty->id,
            'faction_loyalty_npc_id' => $factionLoyaltyNpc->id,
            'fame_tasks' => [[
                'type' => 'bounty',
                'monster_name' => $monster->name,
                'monster_id' => $monster->id,
                'required_amount' => 25,
                'current_amount' => 0,
            ]],
        ]);

        $character = $this->factionLoyaltyBountyHandler->handleBounty($character->refresh(), $monster, 5);

        $task = $character->factionLoyalties->first()
            ->factionLoyaltyNpcs
            ->first()
            ->factionLoyaltyNpcTasks
            ->fame_tasks[0];

        $this->assertEquals(10, $task['current_amount']);
        $this->assertEquals(15, $task['required_amount'] - $task['current_amount']);
    }
}
