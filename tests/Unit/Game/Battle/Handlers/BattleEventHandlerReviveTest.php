<?php

namespace Tests\Unit\Game\Battle\Handlers;

use App\Game\Battle\Events\CharacterRevive;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Battle\Handlers\BattleEventHandler;
use App\Game\Character\Builders\InformationBuilders\CharacterStatBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;

class BattleEventHandlerReviveTest extends TestCase
{
    use CreateItem, RefreshDatabase;

    public function test_revive_puts_whole_health_into_the_monster_fight_cache(): void
    {
        Event::fake([CharacterRevive::class, UpdateCharacterStatus::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->inventoryManagement()
            ->giveItem($this->createItem(['type' => 'helmet', 'dur_mod' => 0.155]), true, 'helmet')
            ->getCharacter();

        $character->update(['is_dead' => true]);

        Cache::put('monster-fight-'.$character->id, ['health' => ['current_character_health' => 0]], 900);

        $builtHealth = resolve(CharacterStatBuilder::class)->setCharacter($character->refresh())->buildHealth();

        resolve(BattleEventHandler::class)->processRevive($character->refresh());

        $cachedHealth = Cache::get('monster-fight-'.$character->id)['health']['current_character_health'];

        $this->assertNotEquals(round($builtHealth), $builtHealth);
        $this->assertEquals(round($builtHealth), $cachedHealth);
        $this->assertFalse($character->refresh()->is_dead);
    }
}
