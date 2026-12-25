<?php

namespace Tests\Unit\Game\Skills\Services;

use App\Flare\Models\Item;
use App\Game\Core\Chance\ChanceCalculator;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Items\Values\ItemEffectType;
use App\Game\Skills\Services\MassDisenchantService;
use App\Game\Skills\Services\SkillBonusService;
use App\Game\Skills\Services\SkillCheckService;
use App\Game\Skills\Values\SkillTypeValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateItemAffix;

class MassDisenchantServiceTest extends TestCase
{
    use CreateItem, CreateItemAffix, RefreshDatabase;

    private ?Item $item;

    private ?CharacterFactory $characterFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->item = $this->createItem(['item_prefix_id' => $this->createItemAffix(['type' => 'prefix'])->id]);
        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->item = null;
        $this->characterFactory = null;
    }

    public function test_disenchanting_never_takes_gold_dust_above_the_cap(): void
    {
        $character = $this->characterFactory->updateCharacter(['gold_dust' => CurrencyLimit::MAX_GOLD_DUST])
            ->inventoryManagement()->giveItemMultipleTimes($this->item, 5)->getCharacter();

        resolve(MassDisenchantService::class)->setUp($character)->disenchantItems($character->inventory->slots);

        $this->assertSame(CurrencyLimit::MAX_GOLD_DUST, $character->refresh()->gold_dust);
        $this->assertSame(0, $character->inventory->slots()->count());
    }

    public function test_a_disenchanting_skill_already_at_max_level_stays_there_with_no_xp(): void
    {
        $character = $this->characterFactory->inventoryManagement()->giveItemMultipleTimes($this->item, 2)->getCharacter();
        $disenchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::DISENCHANTING->value)->first();
        $maxLevel = $disenchantingSkill->baseSkill->max_level;
        $disenchantingSkill->update(['level' => $maxLevel, 'xp' => 5]);

        $massDisenchantService = resolve(MassDisenchantService::class)->setUp($character->refresh());
        $massDisenchantService->disenchantItems($character->inventory->slots);

        $disenchantingSkill = $disenchantingSkill->refresh();

        $this->assertSame($maxLevel, $disenchantingSkill->level);
        $this->assertSame(0, $disenchantingSkill->xp);
        $this->assertSame(0, $massDisenchantService->getDisenchantingTimesLeveled());
    }

    public function test_a_gold_dust_rush_hit_adds_five_percent_of_the_successful_gold_dust(): void
    {
        $questItem = $this->createItem(['type' => 'quest', 'effect' => ItemEffectType::GOLD_DUST_RUSH->value]);
        $character = $this->characterFactory->inventoryManagement()
            ->giveItemMultipleTimes($this->item, 2)->giveItem($questItem)->getCharacter();
        $disenchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::DISENCHANTING->value)->first();
        $disenchantingSkill->update(['level' => $disenchantingSkill->baseSkill->max_level]);
        $character = $character->refresh();

        $massDisenchantService = Mockery::mock(MassDisenchantService::class, [
            resolve(SkillCheckService::class),
            resolve(RandomNumberGenerator::class),
            resolve(ChanceCalculator::class),
            resolve(SkillBonusService::class),
        ])->makePartial()->shouldAllowMockingProtectedMethods();
        $massDisenchantService->shouldReceive('fetchGoldDustAmount')->twice()->andReturn(100);
        $massDisenchantService->shouldReceive('fetchDCRoll')->once()->andReturn(100);

        $massDisenchantService->setUp($character)->disenchantItems($character->inventory->slots->where('item.type', '!=', 'quest'));

        $this->assertSame(210, $massDisenchantService->getTotalGoldDust());
        $this->assertSame(210, $character->refresh()->gold_dust);
    }

    public function test_a_gold_dust_rush_miss_adds_nothing_extra(): void
    {
        $questItem = $this->createItem(['type' => 'quest', 'effect' => ItemEffectType::GOLD_DUST_RUSH->value]);
        $character = $this->characterFactory->inventoryManagement()
            ->giveItemMultipleTimes($this->item, 2)->giveItem($questItem)->getCharacter();
        $disenchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::DISENCHANTING->value)->first();
        $disenchantingSkill->update(['level' => $disenchantingSkill->baseSkill->max_level]);
        $character = $character->refresh();

        $massDisenchantService = Mockery::mock(MassDisenchantService::class, [
            resolve(SkillCheckService::class),
            resolve(RandomNumberGenerator::class),
            resolve(ChanceCalculator::class),
            resolve(SkillBonusService::class),
        ])->makePartial()->shouldAllowMockingProtectedMethods();
        $massDisenchantService->shouldReceive('fetchGoldDustAmount')->twice()->andReturn(100);
        $massDisenchantService->shouldReceive('fetchDCRoll')->once()->andReturn(99);

        $massDisenchantService->setUp($character)->disenchantItems($character->inventory->slots->where('item.type', '!=', 'quest'));

        $this->assertSame(200, $massDisenchantService->getTotalGoldDust());
        $this->assertSame(200, $character->refresh()->gold_dust);
    }

    public function test_the_map_skill_training_bonus_raises_the_xp_each_disenchant_gives(): void
    {
        $character = $this->characterFactory->inventoryManagement()->giveItemMultipleTimes($this->item, 2)->getCharacter();
        $character->map->gameMap->update(['skill_training_bonus' => 1.0]);
        $disenchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::DISENCHANTING->value)->first();
        $disenchantingSkill->update(['level' => $disenchantingSkill->baseSkill->max_level, 'xp' => 0]);
        $enchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::ENCHANTING->value)->first();
        $enchantingSkill->update(['xp' => 0, 'xp_max' => 100000]);
        $character = $character->refresh();

        resolve(MassDisenchantService::class)->setUp($character)->disenchantItems($character->inventory->slots);

        $this->assertSame(50, $enchantingSkill->refresh()->xp);
    }

    public function test_without_a_map_skill_training_bonus_each_disenchant_gives_the_base_xp(): void
    {
        $character = $this->characterFactory->inventoryManagement()->giveItemMultipleTimes($this->item, 2)->getCharacter();
        $character->map->gameMap->update(['skill_training_bonus' => null]);
        $disenchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::DISENCHANTING->value)->first();
        $disenchantingSkill->update(['level' => $disenchantingSkill->baseSkill->max_level, 'xp' => 0]);
        $enchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::ENCHANTING->value)->first();
        $enchantingSkill->update(['xp' => 0, 'xp_max' => 100000]);
        $character = $character->refresh();

        resolve(MassDisenchantService::class)->setUp($character)->disenchantItems($character->inventory->slots);

        $this->assertSame(25, $enchantingSkill->refresh()->xp);
    }

    public function test_successful_disenchants_stop_adding_gold_dust_once_the_run_reaches_the_cap(): void
    {
        $character = $this->characterFactory->inventoryManagement()->giveItemMultipleTimes($this->item, 2)->getCharacter();
        $disenchantingSkill = $character->skills->where('baseSkill.type', SkillTypeValue::DISENCHANTING->value)->first();
        $disenchantingSkill->update(['level' => $disenchantingSkill->baseSkill->max_level]);
        $character = $character->refresh();

        $massDisenchantService = Mockery::mock(MassDisenchantService::class, [
            resolve(SkillCheckService::class),
            resolve(RandomNumberGenerator::class),
            resolve(ChanceCalculator::class),
            resolve(SkillBonusService::class),
        ])->makePartial()->shouldAllowMockingProtectedMethods();
        $massDisenchantService->shouldReceive('fetchGoldDustAmount')->once()->andReturn(CurrencyLimit::MAX_GOLD_DUST);

        $massDisenchantService->setUp($character)->disenchantItems($character->inventory->slots);

        $this->assertSame(CurrencyLimit::MAX_GOLD_DUST, $massDisenchantService->getTotalGoldDust());
        $this->assertSame(0, $character->inventory->slots()->count());
    }
}
