<?php

namespace Tests\Unit\Game\GuideQuests\Listeners;

use App\Game\Core\Events\GameProgressionChanged;
use App\Game\GuideQuests\Events\ShowGuideQuestCompletedToast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGuideQuest;
use Tests\Traits\CreateUserLoginDuration;
use Tests\Traits\CreateUserSession;

class QueueOnlineGuideQuestChecksListenerTest extends TestCase
{
    use CreateGuideQuest, CreateUserLoginDuration, CreateUserSession, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.lifetime' => 60]);
        $this->createGuideQuest(['required_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);
    }

    public function test_an_online_guide_player_gets_the_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createUserSession($character->user);
        $this->createUserLoginDuration(['user_id' => $character->user_id, 'logged_in_at' => now()->subHour(), 'last_heart_beat' => now()->subMinutes(5), 'last_activity' => now()->subMinutes(5)]);

        GameProgressionChanged::dispatch();

        $this->assertSame(
            ['private-guide-quest-completed-toast-'.$character->user_id],
            Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): string => $arguments[0]->broadcastOn()->name)->values()->all(),
        );
    }

    public function test_an_offline_guide_player_gets_no_toast(): void
    {
        (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation();

        GameProgressionChanged::dispatch();

        Event::assertNotDispatched(ShowGuideQuestCompletedToast::class);
    }

    public function test_a_player_with_a_session_row_but_no_open_login_gets_no_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createUserSession($character->user);

        GameProgressionChanged::dispatch();

        Event::assertNotDispatched(ShowGuideQuestCompletedToast::class);
    }

    public function test_a_player_with_an_open_login_but_no_session_row_gets_the_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createUserLoginDuration(['user_id' => $character->user_id, 'logged_in_at' => now()->subHour(), 'last_heart_beat' => now()->subMinutes(5), 'last_activity' => now()->subMinutes(5)]);

        GameProgressionChanged::dispatch();

        $this->assertSame(
            ['private-guide-quest-completed-toast-'.$character->user_id],
            Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): string => $arguments[0]->broadcastOn()->name)->values()->all(),
        );
    }

    public function test_an_online_player_without_the_guide_enabled_gets_no_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => false])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createUserSession($character->user);
        $this->createUserLoginDuration(['user_id' => $character->user_id, 'logged_in_at' => now()->subHour(), 'last_heart_beat' => now()->subMinutes(5), 'last_activity' => now()->subMinutes(5)]);

        GameProgressionChanged::dispatch();

        Event::assertNotDispatched(ShowGuideQuestCompletedToast::class);
    }

    public function test_every_online_guide_player_gets_a_toast(): void
    {
        $first = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $second = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createUserSession($first->user);
        $this->createUserSession($second->user);
        $this->createUserLoginDuration(['user_id' => $first->user_id, 'logged_in_at' => now()->subHour(), 'last_heart_beat' => now()->subMinutes(5), 'last_activity' => now()->subMinutes(5)]);
        $this->createUserLoginDuration(['user_id' => $second->user_id, 'logged_in_at' => now()->subHour(), 'last_heart_beat' => now()->subMinutes(5), 'last_activity' => now()->subMinutes(5)]);

        GameProgressionChanged::dispatch();

        $this->assertEqualsCanonicalizing(
            ['private-guide-quest-completed-toast-'.$first->user_id, 'private-guide-quest-completed-toast-'.$second->user_id],
            Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): string => $arguments[0]->broadcastOn()->name)->values()->all(),
        );
    }
}
