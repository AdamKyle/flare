<?php

namespace Tests\Unit\Game\Core\Controllers\Api;

use App\Flare\Models\Character;
use App\Game\Core\Controllers\Api\TimersController;
use App\Game\Core\Events\ShowCraftingTimeOutEvent;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class TimersControllerTest extends TestCase
{
    use RefreshDatabase;

    private Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-01-01 12:00:00'));

        $this->character = (new CharacterFactory)
            ->createBaseCharacter()
            ->getCharacter();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_null_crafting_timestamp_broadcasts_zero_crafting_timeout(): void
    {
        $captured = null;

        Event::listen(ShowCraftingTimeOutEvent::class, function (ShowCraftingTimeOutEvent $event) use (&$captured) {
            $captured = $event->timeout;
        });

        $this->character->update(['can_craft_again_at' => null]);

        resolve(TimersController::class)->updateTimersForCharacter($this->character->refresh());

        $this->assertSame(0, $captured);
    }

    public function test_expired_crafting_timestamp_broadcasts_zero_crafting_timeout(): void
    {
        $captured = null;

        Event::listen(ShowCraftingTimeOutEvent::class, function (ShowCraftingTimeOutEvent $event) use (&$captured) {
            $captured = $event->timeout;
        });

        $this->character->update(['can_craft_again_at' => now()->subMinutes(5)]);

        resolve(TimersController::class)->updateTimersForCharacter($this->character->refresh());

        $this->assertSame(0, $captured);
    }

    public function test_future_crafting_timestamp_broadcasts_the_remaining_duration(): void
    {
        $captured = null;

        Event::listen(ShowCraftingTimeOutEvent::class, function (ShowCraftingTimeOutEvent $event) use (&$captured) {
            $captured = $event->timeout;
        });

        $this->character->update(['can_craft_again_at' => now()->addSeconds(120)]);

        resolve(TimersController::class)->updateTimersForCharacter($this->character->refresh());

        $this->assertSame(120, $captured);
    }

    public function test_an_expired_attack_timer_lets_the_character_attack_again(): void
    {
        $this->character->update([
            'can_attack' => false,
            'can_attack_again_at' => now()->subSecond(),
        ]);

        resolve(TimersController::class)->updateTimersForCharacter($this->character->refresh());

        $this->assertTrue($this->character->refresh()->can_attack);
        $this->assertNull($this->character->can_attack_again_at);
    }

    public function test_an_attack_timer_that_has_not_run_out_keeps_the_character_locked(): void
    {
        $this->character->update([
            'can_attack' => false,
            'can_attack_again_at' => now()->addSeconds(30),
        ]);

        resolve(TimersController::class)->updateTimersForCharacter($this->character->refresh());

        $this->assertFalse($this->character->refresh()->can_attack);
        $this->assertTrue($this->character->can_attack_again_at->equalTo(now()->addSeconds(30)));
    }
}
