<?php

namespace Tests\Unit\Game\Core\Services;

use App\Flare\Models\Character;
use App\Game\Automation\Values\AutomationType;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use App\Game\Core\Services\GoldRush;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateUserSession;

class GoldRushTest extends TestCase
{
    use CreateCharacterAutomation, CreateUserSession, RefreshDatabase;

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
        parent::tearDown();

        $this->character = null;
    }

    public function test_a_failed_gold_rush_roll_gives_no_gold_rush(): void
    {
        $this->character->map->gameMap->update(['drop_chance_bonus' => 0.0]);
        $this->instance(RandomNumberGenerator::class, new class implements RandomNumberGenerator
        {
            public function numberBetween(int $minimum, int $maximum): int
            {
                return $maximum;
            }
        });

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 100, false);

        $this->assertSame(100, $this->character->refresh()->gold);
        Event::assertNotDispatched(ServerMessageEvent::class);
    }

    public function test_a_gold_rush_sends_no_currency_update_when_the_caller_asks_for_none(): void
    {
        Event::fake([ServerMessageEvent::class, UpdateCharacterCurrenciesEvent::class]);
        $this->createUserSession($this->character->user);

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 20, false);

        $this->assertSame(101, $this->character->refresh()->gold);
        Event::assertNotDispatched(UpdateCharacterCurrenciesEvent::class);
    }

    public function test_a_gold_rush_sends_no_currency_update_to_an_auto_battling_character(): void
    {
        Event::fake([ServerMessageEvent::class, UpdateCharacterCurrenciesEvent::class]);
        $this->createUserSession($this->character->user);
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::EXPLORING->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
        ]);

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 20);

        $this->assertSame(101, $this->character->refresh()->gold);
        Event::assertNotDispatched(UpdateCharacterCurrenciesEvent::class);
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

    public function test_a_character_at_max_gold_gets_no_gold_rush(): void
    {
        $this->character->update(['gold' => CurrencyLimit::MAX_GOLD]);

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 100, false);

        $this->assertSame(CurrencyLimit::MAX_GOLD, $this->character->refresh()->gold);
        Event::assertNotDispatched(ServerMessageEvent::class);
    }

    public function test_a_gold_rush_past_max_gold_caps_the_gold_and_announces_the_cap(): void
    {
        $this->character->update(['gold' => CurrencyLimit::MAX_GOLD - 1]);

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 100, false);

        $this->assertSame(CurrencyLimit::MAX_GOLD, $this->character->refresh()->gold);
        Event::assertDispatched(ServerMessageEvent::class, fn (ServerMessageEvent $event): bool => str_starts_with($event->message, 'You are gold capped!'));
    }

    public function test_a_gold_rush_sends_the_currency_update_to_a_logged_in_character(): void
    {
        Event::fake([ServerMessageEvent::class, UpdateCharacterCurrenciesEvent::class]);
        $this->createUserSession($this->character->user);

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 20);

        $this->assertSame(101, $this->character->refresh()->gold);
        Event::assertDispatched(UpdateCharacterCurrenciesEvent::class);
    }

    public function test_a_gold_rush_sends_no_currency_update_to_a_logged_out_character(): void
    {
        Event::fake([ServerMessageEvent::class, UpdateCharacterCurrenciesEvent::class]);

        resolve(GoldRush::class)->processPotentialGoldRush($this->character->refresh(), 20);

        $this->assertSame(101, $this->character->refresh()->gold);
        Event::assertNotDispatched(UpdateCharacterCurrenciesEvent::class);
    }
}
