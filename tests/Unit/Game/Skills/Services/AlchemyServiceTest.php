<?php

namespace Tests\Unit\Game\Skills\Services;

use App\Flare\Models\GameSkill;
use App\Flare\Models\Item;
use App\Game\Character\Values\CharacterClass;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Messages\Builders\ServerMessageBuilder;
use App\Game\Messages\Events\ServerMessageEvent;
use App\Game\Messages\Types\CharacterMessageTypes;
use App\Game\Messages\Types\CraftingMessageTypes;
use App\Game\Skills\Services\AlchemyService;
use App\Game\Skills\Services\SkillBonusService;
use App\Game\Skills\Services\SkillCheckService;
use App\Game\Skills\Values\SkillTypeValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateClass;
use Tests\Traits\CreateGameSkill;
use Tests\Traits\CreateItem;

class AlchemyServiceTest extends TestCase
{
    use CreateClass, CreateGameSkill, CreateItem, RefreshDatabase;

    private ?CharacterFactory $character;

    private ?AlchemyService $alchemyService;

    private ?Item $alchemyItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();

        $this->alchemyService = resolve(AlchemyService::class);

        $this->alchemyItem = $this->createItem([
            'gold_dust_cost' => 1000,
            'shards_cost' => 1000,
            'skill_level_required' => 1,
            'skill_level_trivial' => 100,
            'crafting_type' => 'alchemy',
            'can_craft' => true,
            'type' => 'alchemy',
        ]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
        $this->alchemyService = null;
        $this->alchemyItem = null;
    }

    public function test_get_alchemy_items_for_crafting()
    {
        $character = $this->character->getCharacter();

        $result = $this->alchemyService->fetchAlchemistItems($character);

        $this->assertNotEmpty($result);
    }

    public function test_get_alchemy_items_as_alchemist_for_the_cost_reduction()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = (new CharacterFactory)->createBaseCharacter([], $this->createClass([
            'name' => CharacterClass::ARCANE_ALCHEMIST->value,
        ]))->assignSkill($this->createGameSkill([
            'type' => SkillTypeValue::ALCHEMY->value,
        ]), 10)->givePlayerLocation()->getCharacter();

        $result = $this->alchemyService->fetchAlchemistItems($character);

        $this->assertNotEmpty($result);
        $this->assertNotEquals($result[0]->gold_dust_cost, $this->alchemyItem->gold_dust_cost);
        $this->assertNotEquals($result[0]->shards_cost, $this->alchemyItem->shards_cost);

        Event::assertDispatched(ServerMessageEvent::class);
    }

    public function test_get_alchemy_items_as_merchant_for_the_cost_reduction()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = (new CharacterFactory)->createBaseCharacter([], $this->createClass([
            'name' => CharacterClass::MERCHANT->value,
        ]))->assignSkill($this->createGameSkill([
            'type' => SkillTypeValue::ALCHEMY->value,
        ]), 10)->givePlayerLocation()->getCharacter();

        $result = $this->alchemyService->fetchAlchemistItems($character);

        $this->assertNotEmpty($result);
        $this->assertNotEquals($result[0]->gold_dust_cost, $this->alchemyItem->gold_dust_cost);
        $this->assertNotEquals($result[0]->shards_cost, $this->alchemyItem->shards_cost);

        Event::assertDispatched(ServerMessageEvent::class);
    }

    public function test_cannot_transmute_item_that_doesnt_exist()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $this->alchemyService->transmute($character, 10);

        Event::assertDispatched(ServerMessageEvent::class);
    }

    public function test_cannot_transmute_item_not_enough_gold_dust()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $this->alchemyService->transmute($character, $this->alchemyItem->id);

        Event::assertDispatched(function (ServerMessageEvent $event) {
            return $event->message === resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CharacterMessageTypes::NOT_ENOUGH_GOLD_DUST);
        });
    }

    public function test_cannot_transmute_item_not_enough_shards()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
        ]);

        $character = $character->refresh();

        $this->alchemyService->transmute($character, $this->alchemyItem->id);

        Event::assertDispatched(function (ServerMessageEvent $event) {
            return $event->message === resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CharacterMessageTypes::NOT_ENOUGH_SHARDS);
        });
    }

    public function test_cannot_transmute_item_level_to_high()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        $this->alchemyItem->update([
            'skill_level_required' => 500,
        ]);

        $this->alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        Event::assertDispatched(function (ServerMessageEvent $event) {
            return $event->message === 'You are too low level to craft: '.$this->alchemyItem->name.'! You lost your investment and epically failed.';
        });
    }

    public function test_transmute_when_level_trivial_too_low()
    {
        Event::fake([ServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        $this->alchemyItem->update([
            'skill_level_trivial' => -10,
        ]);

        $this->alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        Event::assertDispatched(function (ServerMessageEvent $event) {
            return $event->message === resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CraftingMessageTypes::TO_EASY_TO_CRAFT);
        });

        $character = $character->refresh();

        $this->assertEquals(1, $character->alchemyBag->slots()->where('item_id', $this->alchemyItem->id)->value('amount'));
        $this->assertEquals(0, $character->inventory->slots()->where('item_id', $this->alchemyItem->id)->count());
    }

    public function test_transmute()
    {
        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        $this->alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        $character = $character->refresh();

        $this->assertLessThan(CurrencyLimit::MAX_GOLD_DUST, $character->gold_dust);
        $this->assertLessThan(CurrencyLimit::MAX_SHARDS, $character->shards);
    }

    public function test_transmute_and_fail()
    {
        Event::fake([ServerMessageEvent::class]);

        $skillCheckService = Mockery::mock(SkillCheckService::class, [resolve(RandomNumberGenerator::class), resolve(SkillBonusService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $skillCheckService->shouldReceive('rollD400')->andReturn(1, 400);
        $this->instance(SkillCheckService::class, $skillCheckService);

        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        $alchemyService = $this->app->make(AlchemyService::class);

        $alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        Event::assertDispatched(function (ServerMessageEvent $event) {
            return $event->message === resolve(ServerMessageBuilder::class)->buildWithAdditionalInformation(CraftingMessageTypes::FAILED_TO_TRANSMUTE);
        });
    }

    public function test_transmute_and_succeed()
    {
        Event::fake([ServerMessageEvent::class]);

        $skillCheckService = Mockery::mock(SkillCheckService::class, [resolve(RandomNumberGenerator::class), resolve(SkillBonusService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $skillCheckService->shouldReceive('rollD400')->andReturn(400, 1);
        $this->instance(SkillCheckService::class, $skillCheckService);

        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $character = $character->refresh();

        $alchemyService = $this->app->make(AlchemyService::class);

        $alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        $character = $character->refresh();

        $this->assertEquals(1, $character->alchemyBag->slots()->where('item_id', $this->alchemyItem->id)->value('amount'));
        $this->assertEquals(0, $character->inventory->slots()->where('item_id', $this->alchemyItem->id)->count());
        $alchemyBagSlot = $character->alchemyBag->slots()->where('item_id', $this->alchemyItem->id)->first();

        Event::assertDispatched(function (ServerMessageEvent $event) use ($alchemyBagSlot) {
            return $event->id === $alchemyBagSlot->id
                && $event->source === 'alchemy_bag'
                && $event->itemId === $this->alchemyItem->id
                && $event->linkText === $this->alchemyItem->name;
        });
    }

    public function test_transmute_and_succeed_but_inventory_is_full()
    {
        Event::fake([ServerMessageEvent::class]);

        $skillCheckService = Mockery::mock(SkillCheckService::class, [resolve(RandomNumberGenerator::class), resolve(SkillBonusService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $skillCheckService->shouldReceive('rollD400')->andReturn(400, 1);
        $this->instance(SkillCheckService::class, $skillCheckService);

        $character = $this->character->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
            'alchemy_bag_limit' => 1,
        ]);

        $character = $character->refresh();

        $otherAlchemyItem = $this->createItem([
            'type' => 'alchemy',
        ]);

        $character->alchemyBag->slots()->create([
            'character_id' => $character->id,
            'item_id' => $otherAlchemyItem->id,
            'amount' => 1,
        ]);

        $alchemyService = $this->app->make(AlchemyService::class);

        $alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        Event::assertDispatched(function (ServerMessageEvent $event) {
            return $event->message === 'Your Alchemy Bag is full. Use or remove alchemy items before crafting more.';
        });

        $this->assertEquals(0, $character->alchemyBag->slots()->where('item_id', $this->alchemyItem->id)->count());
        $this->assertEquals(0, $character->inventory->slots()->where('item_id', $this->alchemyItem->id)->count());
    }

    public function test_transmute_as_alchemist()
    {
        $skillCheckService = Mockery::mock(SkillCheckService::class, [resolve(RandomNumberGenerator::class), resolve(SkillBonusService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $skillCheckService->shouldReceive('rollD400')->andReturn(400, 1);
        $this->instance(SkillCheckService::class, $skillCheckService);

        $character = (new CharacterFactory)->createBaseCharacter([], $this->createClass([
            'name' => CharacterClass::ARCANE_ALCHEMIST->value,
        ]))->givePlayerLocation()->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $goldDustAfterOriginalCost = CurrencyLimit::MAX_GOLD_DUST - $this->alchemyItem->gold_dust_cost;
        $shardsAfterOriginalCost = CurrencyLimit::MAX_SHARDS - $this->alchemyItem->shards_cost;

        $character = $character->refresh();

        $alchemyService = $this->app->make(AlchemyService::class);

        $alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        $character = $character->refresh();

        $this->assertEquals(1, $character->alchemyBag->slots()->where('item_id', $this->alchemyItem->id)->value('amount'));
        $this->assertEquals(0, $character->inventory->slots()->where('item_id', $this->alchemyItem->id)->count());
        $this->assertGreaterThan($goldDustAfterOriginalCost, $character->gold_dust);
        $this->assertGreaterThan($shardsAfterOriginalCost, $character->shards);
    }

    public function test_transmute_as_merchant()
    {
        $skillCheckService = Mockery::mock(SkillCheckService::class, [resolve(RandomNumberGenerator::class), resolve(SkillBonusService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $skillCheckService->shouldReceive('rollD400')->andReturn(400, 1);
        $this->instance(SkillCheckService::class, $skillCheckService);

        $character = (new CharacterFactory)->createBaseCharacter([], $this->createClass([
            'name' => CharacterClass::MERCHANT->value,
        ]))->givePlayerLocation()->getCharacter();

        $character->update([
            'gold_dust' => CurrencyLimit::MAX_GOLD_DUST,
            'shards' => CurrencyLimit::MAX_SHARDS,
        ]);

        $goldDustAfterOriginalCost = CurrencyLimit::MAX_GOLD_DUST - $this->alchemyItem->gold_dust_cost;
        $shardsAfterOriginalCost = CurrencyLimit::MAX_SHARDS - $this->alchemyItem->shards_cost;

        $character = $character->refresh();

        $alchemyService = $this->app->make(AlchemyService::class);

        $alchemyService->transmute($character, $this->alchemyItem->refresh()->id);

        $character = $character->refresh();

        $this->assertEquals(1, $character->alchemyBag->slots()->where('item_id', $this->alchemyItem->id)->value('amount'));
        $this->assertEquals(0, $character->inventory->slots()->where('item_id', $this->alchemyItem->id)->count());
        $this->assertGreaterThan($goldDustAfterOriginalCost, $character->gold_dust);
        $this->assertGreaterThan($shardsAfterOriginalCost, $character->shards);
    }

    public function test_fetch_character_alchemy_crafting_xp()
    {
        $character = $this->character->getCharacter();

        $alchemyCraftingXpData = $this->alchemyService->fetchSkillXP($character);

        $alchemySkill = $character->skills()->where('game_skill_id', GameSkill::where('type', SkillTypeValue::ALCHEMY->value)->first()->id)->first();

        $expected = [
            'current_xp' => 0,
            'next_level_xp' => $alchemySkill->xp_max,
            'skill_name' => $alchemySkill->baseSkill->name,
            'level' => $alchemySkill->level,
        ];

        $this->assertEquals($alchemyCraftingXpData, $expected);
    }

    public function test_find_alchemy_skill_returns_the_characters_alchemy_skill(): void
    {
        $character = $this->character->getCharacter();

        $skill = $this->alchemyService->findAlchemySkill($character);

        $this->assertNotNull($skill);
        $this->assertSame('Alchemy', $skill->baseSkill->name);
    }

    public function test_find_meaningful_batch_item_returns_highest_requirement_eligible_item(): void
    {
        $character = $this->character->getCharacter();

        $alchemyGameSkill = GameSkill::where('type', SkillTypeValue::ALCHEMY->value)->first();
        $alchemyGameSkill->update(['max_level' => 20]);
        $character->skills()->where('game_skill_id', $alchemyGameSkill->id)->update(['level' => 10]);

        $weakerItem = $this->createItem([
            'gold_dust_cost' => 10,
            'shards_cost' => 10,
            'skill_level_required' => 5,
            'skill_level_trivial' => 100,
            'crafting_type' => 'alchemy',
            'can_craft' => true,
            'type' => 'alchemy',
        ]);
        $strongerItem = $this->createItem([
            'gold_dust_cost' => 10,
            'shards_cost' => 10,
            'skill_level_required' => 10,
            'skill_level_trivial' => 100,
            'crafting_type' => 'alchemy',
            'can_craft' => true,
            'type' => 'alchemy',
        ]);

        $item = $this->alchemyService->findMeaningfulBatchItem($character->refresh());

        $this->assertNotNull($item);
        $this->assertSame($strongerItem->id, $item->id);
        $this->assertNotSame($weakerItem->id, $item->id);
    }

    public function test_find_meaningful_batch_item_returns_null_when_nothing_is_eligible(): void
    {
        $character = $this->character->getCharacter();

        Item::where('crafting_type', 'alchemy')->update(['skill_level_trivial' => 0]);

        $item = $this->alchemyService->findMeaningfulBatchItem($character);

        $this->assertNull($item);
    }

    public function test_resolve_cost_applies_no_discount_for_a_normal_class(): void
    {
        $character = $this->character->getCharacter();

        $cost = $this->alchemyService->resolveCost($character, $this->alchemyItem);

        $this->assertEquals(1000, $cost['gold_dust']);
        $this->assertEquals(1000, $cost['shards']);
    }
}
