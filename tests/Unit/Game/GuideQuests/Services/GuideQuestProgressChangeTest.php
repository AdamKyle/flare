<?php

namespace Tests\Unit\Game\GuideQuests\Services;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\GuideQuests\Events\ShowGuideQuestCompletedToast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGuideQuest;
use Tests\Traits\CreateQuestsCompleted;

class GuideQuestProgressChangeTest extends TestCase
{
    use CreateGuideQuest, CreateQuestsCompleted, RefreshDatabase;

    private ?CharacterFactory $characterFactory = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
    }

    public function test_an_unchanged_ready_state_sends_the_toast_once(): void
    {
        $character = $this->characterFactory->getCharacter();
        $this->createGuideQuest(['required_level' => 1]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);
        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([true], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_an_unchanged_state_that_is_not_ready_sends_a_clearing_toast_once(): void
    {
        $character = $this->characterFactory->getCharacter();
        $this->createGuideQuest(['required_level' => 999]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);
        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_a_newly_met_requirement_that_is_not_ready_sends_a_clearing_toast(): void
    {
        $character = $this->characterFactory->getCharacter();
        $this->createGuideQuest(['required_level' => 5, 'required_reincarnation_amount' => 99]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->characterFactory->updateCharacter(['level' => 5]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([false, false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_handing_in_the_ready_quest_sends_a_new_toast_for_the_next_quest(): void
    {
        $character = $this->characterFactory->getCharacter();
        $readyQuest = $this->createGuideQuest(['required_level' => 1]);
        $this->createGuideQuest(['required_level' => 999, 'parent_id' => $readyQuest->id]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->createQuestsCompleted([
            'character_id' => $character->id,
            'guide_quest_id' => $readyQuest->id,
        ]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([true, false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_each_character_keeps_its_own_guide_quest_snapshot(): void
    {
        $first = $this->characterFactory->getCharacter();
        $second = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
        $this->createGuideQuest(['required_level' => 999]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($first->id, $first->user_id);
        CharacterProgressChanged::dispatch($second->id, $second->user_id);

        $this->assertSame(
            ['private-guide-quest-completed-toast-'.$first->user_id, 'private-guide-quest-completed-toast-'.$second->user_id],
            Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): string => $arguments[0]->broadcastOn()->name)->values()->all(),
        );
    }

    public function test_a_change_in_the_second_current_quest_sends_a_toast(): void
    {
        $character = $this->characterFactory->getCharacter();
        $this->createGuideQuest(['required_reincarnation_amount' => 99]);
        $this->createGuideQuest(['unlock_at_level' => 1, 'required_level' => 5, 'required_reincarnation_amount' => 99]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->characterFactory->updateCharacter(['level' => 5]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([false, false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_an_unchanged_state_is_reported_again_after_one_day(): void
    {
        $this->freezeTime();

        $character = $this->characterFactory->getCharacter();
        $this->createGuideQuest(['required_level' => 999]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->travel(1)->days();

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([false, false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_an_unchanged_state_is_not_reported_again_within_one_day(): void
    {
        $this->freezeTime();

        $character = $this->characterFactory->getCharacter();
        $this->createGuideQuest(['required_level' => 999]);

        Event::fake([ShowGuideQuestCompletedToast::class]);

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->travel(86399)->seconds();

        CharacterProgressChanged::dispatch($character->id, $character->user_id);

        $this->assertSame([false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }
}
