<?php

namespace Tests\Unit\Game\Kingdoms\Handlers;

use App\Game\Kingdoms\Handlers\GiveKingdomsToNpcHandler;
use App\Game\Maps\Events\RefreshCharacterMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class GiveKingdomsToNpcHandlerTest extends TestCase
{
    use RefreshDatabase;

    public function test_giving_one_kingdom_to_the_npc_tells_the_former_owner_map_to_refresh(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->kingdomManagement()
            ->assignKingdom()
            ->getCharacter();
        $kingdom = $character->kingdoms()->first();

        resolve(GiveKingdomsToNpcHandler::class)->giveKingdomToNPC($kingdom);

        $this->assertTrue($kingdom->refresh()->npc_owned);
        Event::assertDispatched(RefreshCharacterMap::class, function (RefreshCharacterMap $event) use ($character): bool {
            return $event->userId === $character->user_id;
        });
    }

    public function test_giving_every_kingdom_to_the_npc_tells_the_former_owner_map_to_refresh(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->kingdomManagement()
            ->assignKingdom()
            ->assignKingdom()
            ->getCharacter();

        resolve(GiveKingdomsToNpcHandler::class)->giveKingdoms($character->user);

        $this->assertSame(0, $character->kingdoms()->count());
        Event::assertDispatched(RefreshCharacterMap::class, function (RefreshCharacterMap $event) use ($character): bool {
            return $event->userId === $character->user_id;
        });
    }

    public function test_a_character_without_kingdoms_does_not_refresh_the_map(): void
    {
        Event::fake([RefreshCharacterMap::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();

        resolve(GiveKingdomsToNpcHandler::class)->giveKingdoms($character->user);

        Event::assertNotDispatched(RefreshCharacterMap::class);
    }
}
