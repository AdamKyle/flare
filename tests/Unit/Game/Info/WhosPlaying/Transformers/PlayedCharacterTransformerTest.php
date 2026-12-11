<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Transformers;

use App\Game\Info\WhosPlaying\Services\OnlineCharactersService;
use App\Game\Info\WhosPlaying\Transformers\PlayedCharacterTransformer;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUserLoginDuration;

class PlayedCharacterTransformerTest extends TestCase
{
    use CreateUserLoginDuration, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
    }

    public function test_transforms_time_played_into_the_public_character_row(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->assignAutomation([])->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:25:00',
            'last_heart_beat' => '2026-01-01 08:25:00',
            'last_activity' => '2026-01-01 08:25:00',
            'duration_in_seconds' => 1500,
        ]);
        $played = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1)->items()[0];

        $row = resolve(PlayedCharacterTransformer::class)->transform($played);

        $this->assertSame([
            'name' => $character->name,
            'level' => $character->level,
            'map' => 'Surface',
            'currently_exploring' => false,
            'duration' => 1500,
            'last_activity' => $played->last_activity->toIso8601String(),
        ], $row);
    }

    public function test_reports_no_map_for_a_played_character_without_a_location(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:25:00',
            'last_heart_beat' => '2026-01-01 08:25:00',
            'last_activity' => '2026-01-01 08:25:00',
            'duration_in_seconds' => 1500,
        ]);
        $played = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1)->items()[0];

        $row = resolve(PlayedCharacterTransformer::class)->transform($played);

        $this->assertNull($row['map']);
    }
}
