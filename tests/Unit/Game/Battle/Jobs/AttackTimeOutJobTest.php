<?php

namespace Tests\Unit\Game\Battle\Jobs;

use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Battle\Jobs\AttackTimeOutJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class AttackTimeOutJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_attack_timeout_ending_lets_the_character_attack_again(): void
    {
        Event::fake([UpdateCharacterStatus::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        $character->update(['can_attack' => false, 'can_attack_again_at' => now()->addSeconds(10)]);

        AttackTimeOutJob::dispatch($character->refresh());

        $character = $character->refresh();

        $this->assertTrue($character->can_attack);
        $this->assertNull($character->can_attack_again_at);
        Event::assertDispatched(UpdateCharacterStatus::class);
    }
}
