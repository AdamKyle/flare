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
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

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
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

        $this->assertNull($row['map']);
    }

    public function test_exposes_only_the_public_online_row_keys(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

        $this->assertEqualsCanonicalizing(['name', 'level', 'map', 'currently_exploring', 'duration', 'last_activity', 'is_idle'], array_keys($row));
    }

    public function test_keeps_a_character_active_when_the_last_activity_is_exactly_the_idle_threshold_old(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:30:00',
        ]);
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

        $this->assertFalse($row['is_idle']);
    }

    public function test_keeps_a_character_active_at_the_idle_threshold_when_the_clock_is_part_way_through_a_second(): void
    {
        $this->travelTo('2026-01-01 12:00:00.400000');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:30:00',
        ]);
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

        $this->assertFalse($row['is_idle']);
    }

    public function test_marks_a_character_idle_when_the_last_activity_is_a_second_past_the_idle_threshold(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:29:59',
        ]);
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

        $this->assertTrue($row['is_idle']);
    }

    public function test_marks_a_character_idle_when_the_last_activity_is_older_than_a_shorter_configured_threshold(): void
    {
        config(['whos_playing.idle_after_minutes' => 10]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:45:00',
        ]);
        $session = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1)->items()[0];

        $row = resolve(OnlineCharacterTransformer::class)->transform($session);

        $this->assertTrue($row['is_idle']);
    }
}
