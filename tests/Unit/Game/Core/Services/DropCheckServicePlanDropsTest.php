<?php

namespace Tests\Unit\Game\Core\Services;

use App\Flare\Models\Item;
use App\Game\Core\Chance\ChanceCalculator;
use App\Game\Core\Chance\DropCheckCalculator;
use App\Game\Core\Services\DropCheckService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateItemAffix;
use Tests\Traits\CreateMonster;

class DropCheckServicePlanDropsTest extends TestCase
{
    use CreateItem, CreateItemAffix, CreateMonster, RefreshDatabase;

    public function test_a_certain_drop_check_plans_one_monster_drop_with_an_affix(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createItem(['type' => 'weapon', 'skill_level_required' => 1]);
        $this->createItemAffix(['type' => 'prefix', 'skill_level_required' => 1]);
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'drop_check' => 1.0,
            'quest_item_id' => null,
        ]);

        $plan = resolve(DropCheckService::class)->planDrops($character->refresh(), $monster, 1, 0.0);

        $monsterDrops = collect($plan['drops'])->where('source', 'monster_drop');

        $this->assertCount(1, $monsterDrops);
        $this->assertNotNull(Item::find($monsterDrops->first()['item_id'])->item_prefix_id);
    }

    public function test_a_failed_drop_roll_plans_no_monster_drop(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $character->update(['level' => 20]);
        $this->createItem(['type' => 'weapon', 'skill_level_required' => 1]);
        $this->createItemAffix(['type' => 'prefix', 'skill_level_required' => 1]);
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'drop_check' => 0,
            'quest_item_id' => null,
        ]);
        $dropCheckCalculator = Mockery::mock(DropCheckCalculator::class, [resolve(ChanceCalculator::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $dropCheckCalculator->shouldReceive('canGetReward')->andReturn(false);
        $this->instance(DropCheckCalculator::class, $dropCheckCalculator);

        $plan = resolve(DropCheckService::class)->planDrops($character->refresh(), $monster, 1, 0.0);

        $this->assertCount(0, collect($plan['drops'])->where('source', 'monster_drop'));
    }
}
