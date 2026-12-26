<?php

namespace Tests\Unit\Game\Battle\Services;

use App\Game\Battle\Services\BattleDrop;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;

class BattleDropTest extends TestCase
{
    use CreateItem, RefreshDatabase;

    public function test_mythic_item_drop_names_the_enemys_corpse(): void
    {
        Event::fake([ServerMessageEvent::class, GlobalMessageEvent::class]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $item = $this->createItem(['type' => 'weapon', 'name' => 'Corpse Blade']);

        resolve(BattleDrop::class)->giveMythicItem($character, $item);

        $this->assertTrue($character->refresh()->inventory->slots()->where('item_id', $item->id)->exists());
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => $event->message === 'You found: '.$item->affix_name." on the enemy's corpse.");
        Event::assertDispatched(GlobalMessageEvent::class, fn (GlobalMessageEvent $event): bool => $event->message === $character->name." Has found a mythical item on the enemy's corpse! Such a rare drop!");
    }

    public function test_quest_item_drop_names_the_enemys_corpse(): void
    {
        Event::fake([ServerMessageEvent::class, GlobalMessageEvent::class]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $item = $this->createItem(['type' => 'quest', 'name' => 'Corpse Letter']);

        resolve(BattleDrop::class)->giveMythicItem($character, $item);

        $this->assertTrue($character->refresh()->inventory->slots()->where('item_id', $item->id)->exists());
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => $event->message === 'You found: '.$item->affix_name." on the enemy's corpse.");
    }
}
