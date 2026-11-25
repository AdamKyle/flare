<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Transformers;

use App\Game\Info\WhosPlaying\Services\OnlineCharactersService;
use App\Game\Info\WhosPlaying\Transformers\OnlineCharacterTransformer;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUserLoginDuration;

class OnlineCharacterTransformerTest extends TestCase
{
    use CreateUserLoginDuration, RefreshDatabase;

    public function test_transforms_an_online_session_into_the_public_character_row(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->assignAutomation([])->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:58:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $session = (new OnlineCharactersService)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = (new OnlineCharacterTransformer)->transform($session);

        $this->assertSame([
            'name' => $character->name,
            'level' => $character->level,
            'map' => 'Surface',
            'currently_exploring' => true,
            'duration' => 3600,
            'last_activity' => $session->last_activity->toIso8601String(),
        ], $row);
    }

    public function test_reports_no_map_for_an_online_character_without_a_location(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $session = (new OnlineCharactersService)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = (new OnlineCharacterTransformer)->transform($session);

        $this->assertNull($row['map']);
    }
}
