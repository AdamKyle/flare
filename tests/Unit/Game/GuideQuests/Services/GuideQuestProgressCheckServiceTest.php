<?php

namespace Tests\Unit\Game\GuideQuests\Services;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\GuideQuests\Events\ShowGuideQuestCompletedToast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGuideQuest;

class GuideQuestProgressCheckServiceTest extends TestCase
{
    use CreateGuideQuest, RefreshDatabase;

    public function test_a_ready_guide_quest_sends_the_completed_toast_to_the_character_user(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertDispatchedTimes(ShowGuideQuestCompletedToast::class, 1);
        Event::assertDispatched(
            ShowGuideQuestCompletedToast::class,
            fn (ShowGuideQuestCompletedToast $event): bool => $event->showQuestCompleted
                && $event->broadcastOn()->name === 'private-guide-quest-completed-toast-'.$character->user_id,
        );
    }

    public function test_a_user_without_the_guide_enabled_gets_no_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => false])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertNotDispatched(ShowGuideQuestCompletedToast::class);
    }

    public function test_a_character_without_a_current_guide_quest_gets_no_ready_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertNotDispatched(
            ShowGuideQuestCompletedToast::class,
            fn (ShowGuideQuestCompletedToast $event): bool => $event->showQuestCompleted,
        );
    }

    public function test_a_missing_character_gets_no_toast(): void
    {
        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch(999999, 999999);

        Event::assertNotDispatched(ShowGuideQuestCompletedToast::class);
    }

    public function test_a_current_guide_quest_that_is_not_ready_gets_no_ready_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 999]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertNotDispatched(
            ShowGuideQuestCompletedToast::class,
            fn (ShowGuideQuestCompletedToast $event): bool => $event->showQuestCompleted,
        );
    }

    public function test_one_ready_quest_among_two_current_quests_sends_the_completed_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 999]);
        $this->createGuideQuest(['required_level' => 1, 'unlock_at_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertDispatchedTimes(ShowGuideQuestCompletedToast::class, 1);
        Event::assertDispatched(
            ShowGuideQuestCompletedToast::class,
            fn (ShowGuideQuestCompletedToast $event): bool => $event->showQuestCompleted,
        );
    }

    public function test_a_ready_quest_before_a_not_ready_quest_sends_the_completed_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 1]);
        $this->createGuideQuest(['required_level' => 999, 'unlock_at_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertDispatchedTimes(ShowGuideQuestCompletedToast::class, 1);
        Event::assertDispatched(
            ShowGuideQuestCompletedToast::class,
            fn (ShowGuideQuestCompletedToast $event): bool => $event->showQuestCompleted,
        );
    }

    public function test_two_ready_current_quests_send_one_completed_toast(): void
    {
        $character = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 1]);
        $this->createGuideQuest(['required_level' => 1, 'unlock_at_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        Event::assertDispatchedTimes(ShowGuideQuestCompletedToast::class, 1);
    }
}
