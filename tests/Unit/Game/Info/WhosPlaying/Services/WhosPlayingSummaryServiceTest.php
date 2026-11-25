<?php

namespace Tests\Unit\Game\Info\WhosPlaying\Services;

use App\Game\Info\WhosPlaying\Services\OnlineCharactersService;
use App\Game\Info\WhosPlaying\Services\WhosPlayingSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateUser;
use Tests\Traits\CreateUserLoginDuration;

class WhosPlayingSummaryServiceTest extends TestCase
{
    use CreateUser, CreateUserLoginDuration, RefreshDatabase;

    public function test_counts_sign_ups_for_the_last_hour_today_last_month_and_last_year(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->createUser(['created_at' => '2026-01-01 11:30:00']);
        $this->createUser(['created_at' => '2026-01-01 06:00:00']);
        $this->createUser(['created_at' => '2025-12-15 12:00:00']);
        $this->createUser(['created_at' => '2025-06-01 12:00:00']);
        $this->createUser(['created_at' => '2024-06-01 12:00:00']);

        $summary = (new WhosPlayingSummaryService(new OnlineCharactersService))->summary();

        $this->assertSame(['today' => 2, 'last_hour' => 1, 'last_month' => 3, 'last_year' => 4], $summary['signup_summary']);
    }

    public function test_counts_sign_ups_made_exactly_at_the_start_of_each_window(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $this->createUser(['created_at' => '2026-01-01 00:00:00']);
        $this->createUser(['created_at' => '2026-01-01 11:00:00']);
        $this->createUser(['created_at' => '2025-12-01 12:00:00']);
        $this->createUser(['created_at' => '2025-01-01 12:00:00']);

        $summary = (new WhosPlayingSummaryService(new OnlineCharactersService))->summary();

        $this->assertSame(['today' => 2, 'last_hour' => 1, 'last_month' => 3, 'last_year' => 4], $summary['signup_summary']);
    }

    public function test_counts_logins_for_the_last_hour_today_last_month_and_last_year(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $user = $this->createUser();
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 11:30:00',
            'last_heart_beat' => '2026-01-01 11:30:00',
            'last_activity' => '2026-01-01 11:30:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2026-01-01 06:00:00',
            'last_heart_beat' => '2026-01-01 06:00:00',
            'last_activity' => '2026-01-01 06:00:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2025-12-15 12:00:00',
            'last_heart_beat' => '2025-12-15 12:00:00',
            'last_activity' => '2025-12-15 12:00:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2025-06-01 12:00:00',
            'last_heart_beat' => '2025-06-01 12:00:00',
            'last_activity' => '2025-06-01 12:00:00',
        ]);
        $this->createUserLoginDuration([
            'user_id' => $user->id,
            'logged_in_at' => '2024-06-01 12:00:00',
            'last_heart_beat' => '2024-06-01 12:00:00',
            'last_activity' => '2024-06-01 12:00:00',
        ]);

        $summary = (new WhosPlayingSummaryService(new OnlineCharactersService))->summary();

        $this->assertSame(['today' => 2, 'last_hour' => 1, 'last_month' => 3, 'last_year' => 4], $summary['login_summary']);
    }

    public function test_counts_the_characters_online_right_now(): void
    {
        $this->travelTo('2026-01-01 12:00:00');
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $this->createUserLoginDuration([
            'user_id' => $character->user_id,
            'logged_in_at' => '2026-01-01 11:00:00',
            'last_heart_beat' => '2026-01-01 11:55:00',
            'last_activity' => '2026-01-01 11:55:00',
        ]);

        $summary = (new WhosPlayingSummaryService(new OnlineCharactersService))->summary();

        $this->assertSame(1, $summary['online_now']);
    }
}
