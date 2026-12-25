<?php

namespace Tests\Unit\Game\Skills\Services;

use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Skills\Services\MassDisenchantService;
use App\Game\Skills\Values\SkillTypeValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateItemAffix;

class MassDisenchantServiceTest extends TestCase
{
    use CreateItem, CreateItemAffix, RefreshDatabase;

    public function test_disenchanting_never_takes_gold_dust_above_the_cap(): void
    {
        $item = $this->createItem(['item_prefix_id' => $this->createItemAffix(['type' => 'prefix'])->id]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()
            ->updateCharacter(['gold_dust' => CurrencyLimit::MAX_GOLD_DUST])
            ->inventoryManagement()->giveItemMultipleTimes($item, 5)->getCharacter();

        resolve(MassDisenchantService::class)->setUp($character)->disenchantItems($character->inventory->slots);

        $this->assertSame(CurrencyLimit::MAX_GOLD_DUST, $character->refresh()->gold_dust);
        $this->assertSame(0, $character->inventory->slots()->count());
    }

    public function test_a_disenchanting_skill_already_at_max_level_stays_there_with_no_xp(): void
    {
        $item = $this->createItem(['item_prefix_id' => $this->createItemAffix(['type' => 'prefix'])->id]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()
            ->inventoryManagement()->giveItemMultipleTimes($item, 2)->getCharacter();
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
}
