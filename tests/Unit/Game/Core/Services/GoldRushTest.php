<?php

namespace Tests\Unit\Game\Core\Services;

use App\Flare\Models\Character;
use App\Game\Core\Services\GoldRush;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class GoldRushTest extends TestCase
{
    use RefreshDatabase;

    private ?Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ServerMessageEvent::class]);

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->character->map->gameMap->update(['drop_chance_bonus' => 1.0]);
        $this->character->update(['gold' => 100]);
    }

    protected function tearDown(): void
    {
        $this->character = null;

        parent::tearDown();
    }

    public function test_twenty_gold_gained_at_a_certain_chance_gives_one_gold_and_announces_the_gold_rush(): void
    {
        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 20, false);

        $this->assertSame(101, $this->character->refresh()->gold);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => str_starts_with($event->message, 'Gold Rush! Your gold has increased by: 1 Gold!'));
    }

    public function test_nineteen_gold_gained_gives_no_gold_rush(): void
    {
        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 19, false);

        $this->assertSame(100, $this->character->refresh()->gold);
        Event::assertNotDispatched(ServerMessageEvent::class);
    }
}
