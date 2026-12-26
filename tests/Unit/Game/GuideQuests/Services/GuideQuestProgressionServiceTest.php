<?php

namespace Tests\Unit\Game\GuideQuests\Services;

use App\Flare\Models\Character;
use App\Game\Events\Values\EventType;
use App\Game\GuideQuests\Services\GuideQuestProgressionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateEvent;
use Tests\Traits\CreateGuideQuest;
use Tests\Traits\CreateQuestsCompleted;

class GuideQuestProgressionServiceTest extends TestCase
{
    use CreateEvent, CreateGuideQuest, CreateQuestsCompleted, RefreshDatabase;

    private ?Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_regular_progression_moves_to_the_next_root_when_the_first_chain_is_complete(): void
    {
        $character = $this->character;
        $firstRoot = $this->createGuideQuest();
        $secondRoot = $this->createGuideQuest();
        $this->createQuestsCompleted(['character_id' => $character->id, 'guide_quest_id' => $firstRoot->id]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([$secondRoot->id], collect($quests)->pluck('id')->all());
    }

    public function test_second_running_event_root_is_returned_when_the_first_event_has_no_quest(): void
    {
        $character = $this->character;
        $this->createEvent(['type' => EventType::WINTER_EVENT]);
        $this->createEvent(['type' => EventType::DELUSIONAL_MEMORIES_EVENT]);
        $delusionalRoot = $this->createGuideQuest(['only_during_event' => EventType::DELUSIONAL_MEMORIES_EVENT]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([$delusionalRoot->id], collect($quests)->pluck('id')->all());
    }

    public function test_regular_progression_returns_the_first_incomplete_quest_in_the_chain(): void
    {
        $character = $this->character;
        $root = $this->createGuideQuest();
        $child = $this->createGuideQuest(['parent_id' => $root->id]);
        $this->createQuestsCompleted([
            'character_id' => $character->id,
            'guide_quest_id' => $root->id,
        ]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([$child->id], collect($quests)->pluck('id')->all());
    }

    public function test_running_event_returns_the_next_incomplete_event_quest(): void
    {
        $character = $this->character;
        $this->createEvent(['type' => EventType::WINTER_EVENT]);
        $root = $this->createGuideQuest(['only_during_event' => EventType::WINTER_EVENT]);
        $child = $this->createGuideQuest([
            'parent_id' => $root->id,
            'only_during_event' => EventType::WINTER_EVENT,
        ]);
        $this->createQuestsCompleted([
            'character_id' => $character->id,
            'guide_quest_id' => $root->id,
        ]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([$child->id], collect($quests)->pluck('id')->all());
    }

    public function test_level_unlocked_quest_is_returned_when_the_character_reaches_its_level(): void
    {
        $character = $this->character;
        $quest = $this->createGuideQuest(['unlock_at_level' => $character->level]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([$quest->id], collect($quests)->pluck('id')->all());
    }

    public function test_regular_progression_returns_nothing_when_the_whole_chain_is_complete(): void
    {
        $character = $this->character;
        $root = $this->createGuideQuest();
        $child = $this->createGuideQuest(['parent_id' => $root->id]);
        $this->createQuestsCompleted(['character_id' => $character->id, 'guide_quest_id' => $root->id]);
        $this->createQuestsCompleted(['character_id' => $character->id, 'guide_quest_id' => $child->id]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([], collect($quests)->pluck('id')->all());
    }

    public function test_running_event_quest_is_returned_when_the_character_reaches_its_unlock_level(): void
    {
        $character = $this->character;
        $character->update(['level' => 5]);
        $this->createEvent(['type' => EventType::WINTER_EVENT]);
        $root = $this->createGuideQuest([
            'only_during_event' => EventType::WINTER_EVENT,
            'unlock_at_level' => 5,
        ]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character->refresh());

        $this->assertSame([$root->id], collect($quests)->pluck('id')->all());
    }

    public function test_running_event_quest_is_not_returned_below_its_unlock_level(): void
    {
        $character = $this->character;
        $this->createEvent(['type' => EventType::WINTER_EVENT]);
        $this->createGuideQuest([
            'only_during_event' => EventType::WINTER_EVENT,
            'unlock_at_level' => 5,
        ]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame(1, $character->level);
        $this->assertSame([], collect($quests)->pluck('id')->all());
    }

    public function test_running_event_quest_without_an_unlock_level_is_returned_at_level_one(): void
    {
        $character = $this->character;
        $this->createEvent(['type' => EventType::WINTER_EVENT]);
        $root = $this->createGuideQuest(['only_during_event' => EventType::WINTER_EVENT]);

        $quests = resolve(GuideQuestProgressionService::class)->currentQuests($character);

        $this->assertSame([$root->id], collect($quests)->pluck('id')->all());
    }
}
