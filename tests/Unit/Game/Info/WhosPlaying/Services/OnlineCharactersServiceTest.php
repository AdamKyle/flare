<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Game\Info\WhosPlaying\Services\OnlineCharactersService;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class OnlineCharactersServiceTest extends TestCase
{
    use CreateGameMap, CreateUser, CreateUserLoginDuration, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-01 12:00:00');
    }

    public function test_lists_a_character_with_an_open_session_and_a_fresh_heartbeat(): void
    {
        config(['session.lifetime' => 60]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame(1, $page->total());
        $this->assertSame($character->user_id, $page->items()[0]->user_id);
    }

    public function test_excludes_a_character_whose_heartbeat_is_older_than_the_session_lifetime(): void
    {
        config(['session.lifetime' => 30]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:29:00',
            'last_activity' => '2026-01-01 11:29:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_lists_a_character_whose_heartbeat_is_exactly_one_session_lifetime_old(): void
    {
        config(['session.lifetime' => 60]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame(1, $page->total());
    }

    public function test_counts_a_character_whose_heartbeat_is_exactly_one_session_lifetime_old_in_the_online_total(): void
    {
        config(['session.lifetime' => 60]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);

        $total = resolve(OnlineCharactersService::class)->countOnline();

        $this->assertSame(1, $total);
    }

    public function test_counts_a_character_whose_heartbeat_is_exactly_one_session_lifetime_old_in_the_map_count(): void
    {
        config(['session.lifetime' => 60]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:00:00',
            'last_activity' => '2026-01-01 11:00:00',
        ]);

        $counts = resolve(OnlineCharactersService::class)->countOnlineByMap();

        $this->assertSame([$character->map->game_map_id => 1], $counts);
    }

    public function test_lists_the_longest_online_character_first(): void
    {
        config(['session.lifetime' => 60]);

        $recent = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $longest = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $recent->user_id,
            'logged_in_at' => '2026-01-01 11:30:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $longest->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame($longest->user_id, $page->items()[0]->user_id);
    }

    public function test_sums_the_completed_sessions_of_a_character_over_the_period(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2025-12-31 08:00:00',
            'logged_out_at' => '2025-12-31 08:15:00',
            'last_heart_beat' => '2025-12-31 08:15:00',
            'last_activity' => '2025-12-31 08:15:00',
            'duration_in_seconds' => 900,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame(1500, $page->items()[0]->total_duration);
    }

    public function test_excludes_sessions_older_than_the_period(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2025-12-20 08:00:00',
            'logged_out_at' => '2025-12-20 08:10:00',
            'last_heart_beat' => '2025-12-20 08:10:00',
            'last_activity' => '2025-12-20 08:10:00',
            'duration_in_seconds' => 600,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_excludes_a_closed_session_from_who_is_online(): void
    {
        config(['session.lifetime' => 60]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'logged_out_at' => '2026-01-01 11:50:00',
            'last_heart_beat' => '2026-01-01 11:50:00',
            'last_activity' => '2026-01-01 11:50:00',
            'duration_in_seconds' => 3000,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_excludes_a_user_without_a_character_from_who_is_online(): void
    {
        config(['session.lifetime' => 60]);

        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_excludes_an_open_session_from_who_played(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_ranks_the_character_with_the_most_time_played_first(): void
    {
        $lesser = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $most = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $lesser->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);
        $this->createUserLoginDuration([
            'user_id' => $most->user_id,
            'logged_in_at' => '2026-01-01 09:00:00',
            'logged_out_at' => '2026-01-01 09:15:00',
            'last_heart_beat' => '2026-01-01 09:15:00',
            'last_activity' => '2026-01-01 09:15:00',
            'duration_in_seconds' => 900,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame($most->user_id, $page->items()[0]->user_id);
    }

    public function test_reports_the_latest_activity_of_the_character_over_the_period(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 09:00:00',
            'logged_out_at' => '2026-01-01 09:15:00',
            'last_heart_beat' => '2026-01-01 09:15:00',
            'last_activity' => '2026-01-01 09:15:00',
            'duration_in_seconds' => 900,
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame('2026-01-01 09:15:00', $page->items()[0]->last_activity->toDateTimeString());
    }

    public function test_lists_a_session_from_exactly_thirty_one_days_ago_in_the_last_month(): void
    {
        $this->travelTo('2026-03-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-29 12:00:00',
            'logged_out_at' => '2026-01-29 12:10:00',
            'last_heart_beat' => '2026-01-29 12:10:00',
            'last_activity' => '2026-01-29 12:10:00',
            'duration_in_seconds' => 600,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_MONTH, 10, 1);

        $this->assertSame(1, $page->total());
    }

    public function test_leaves_out_a_session_from_one_second_before_thirty_one_days_ago_in_the_last_month(): void
    {
        $this->travelTo('2026-03-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-29 11:59:59',
            'logged_out_at' => '2026-01-29 12:09:59',
            'last_heart_beat' => '2026-01-29 12:09:59',
            'last_activity' => '2026-01-29 12:09:59',
            'duration_in_seconds' => 600,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_MONTH, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_excludes_a_user_without_a_character_from_who_played(): void
    {
        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:10:00',
            'last_heart_beat' => '2026-01-01 08:10:00',
            'last_activity' => '2026-01-01 08:10:00',
            'duration_in_seconds' => 600,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_excludes_a_zero_length_session_from_who_played(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 08:00:00',
            'logged_out_at' => '2026-01-01 08:00:00',
            'last_heart_beat' => '2026-01-01 08:00:00',
            'last_activity' => '2026-01-01 08:00:00',
            'duration_in_seconds' => 0,
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::LAST_SEVEN_DAYS, 10, 1);

        $this->assertSame(0, $page->total());
    }

    public function test_counts_the_online_characters_on_each_map(): void
    {
        config(['session.lifetime' => 60]);

        $surface = $this->createGameMap(['default' => true]);
        $labyrinth = $this->createGameMap(['default' => false]);
        $first = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $surface)->getCharacter();
        $second = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $surface)->getCharacter();
        $third = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $labyrinth)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $first->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $second->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $third->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $counts = resolve(OnlineCharactersService::class)->countOnlineByMap();

        $this->assertSame(2, $counts[$surface->id]);
        $this->assertSame(1, $counts[$labyrinth->id]);
    }

    public function test_leaves_a_user_without_a_character_out_of_the_map_counts(): void
    {
        config(['session.lifetime' => 60]);

        $surface = $this->createGameMap(['default' => true]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $surface)->getCharacter();
        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $counts = resolve(OnlineCharactersService::class)->countOnlineByMap();

        $this->assertSame([$surface->id => 1], $counts);
    }

    public function test_counts_a_character_with_two_open_sessions_once(): void
    {
        config(['session.lifetime' => 60]);

        $surface = $this->createGameMap(['default' => true]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $counts = resolve(OnlineCharactersService::class)->countOnlineByMap();

        $this->assertSame(1, $counts[$surface->id]);
    }

    public function test_leaves_an_offline_character_out_of_the_map_count(): void
    {
        config(['session.lifetime' => 30]);
        $surface = $this->createGameMap(['default' => true]);
        $online = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $surface)->getCharacter();
        $offline = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16, $surface)->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $online->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $offline->user_id,
            'logged_in_at' => '2026-01-01 10:00:00',
            'last_heart_beat' => '2026-01-01 11:29:00',
            'last_activity' => '2026-01-01 11:29:00',
        ]);

        $counts = resolve(OnlineCharactersService::class)->countOnlineByMap();

        $this->assertSame(1, $counts[$surface->id]);
    }

    public function test_counts_a_character_with_two_open_sessions_once_in_the_online_total(): void
    {
        config(['session.lifetime' => 30]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:40:00',
            'last_heart_beat' => '2026-01-01 11:40:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:40:05',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $total = resolve(OnlineCharactersService::class)->countOnline();

        $this->assertSame(1, $total);
    }

    public function test_lists_a_character_with_two_open_sessions_once(): void
    {
        config(['session.lifetime' => 30]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:40:00',
            'last_heart_beat' => '2026-01-01 11:40:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:40:05',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame(1, $page->total());
    }

    public function test_lists_the_latest_open_session_of_a_character_with_two(): void
    {
        config(['session.lifetime' => 30]);
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:40:00',
            'last_heart_beat' => '2026-01-01 11:40:00',
            'last_activity' => '2026-01-01 11:40:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:40:05',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $page = resolve(OnlineCharactersService::class)->paginate(WhosPlayingPeriod::NOW, 10, 1);

        $this->assertSame('2026-01-01 11:40:05', $page->items()[0]->logged_in_at->toDateTimeString());
    }
}
