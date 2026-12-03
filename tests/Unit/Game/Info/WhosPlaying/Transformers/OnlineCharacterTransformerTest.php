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

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
        config(['session.lifetime' => 60, 'whos_playing.idle_after_minutes' => 30]);
    }

    public function test_transforms_an_online_session_into_the_public_character_row(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->assignAutomation([])->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:58:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $session = (new OnlineCharactersService)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = (new OnlineCharacterTransformer)->transform($session);

        $this->assertSame($character->name, $row['name']);
        $this->assertSame($character->level, $row['level']);
        $this->assertSame('Surface', $row['map']);
        $this->assertTrue($row['currently_exploring']);
        $this->assertSame(3600, $row['duration']);
        $this->assertSame($session->last_activity->toIso8601String(), $row['last_activity']);
    }

    public function test_reports_no_map_for_an_online_character_without_a_location(): void
    {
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
