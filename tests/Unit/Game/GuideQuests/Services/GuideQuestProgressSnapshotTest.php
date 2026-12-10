<?php

namespace Tests\Unit\Game\GuideQuests\Services;

use App\Flare\Models\Character;
use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\GuideQuests\Events\ShowGuideQuestCompletedToast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateBatchCrafting;
use Tests\Traits\CreateGuideQuest;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateQuestsCompleted;

class GuideQuestProgressSnapshotTest extends TestCase
{
    use CreateBatchCrafting, CreateGuideQuest, CreateItem, CreateQuestsCompleted, RefreshDatabase;

    private ?CharacterFactory $characterFactory = null;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)
            ->setAttributesOnUserForCreation(['guide_enabled' => true])
            ->createBaseCharacter()
            ->givePlayerLocation();
        $this->character = $this->characterFactory->getCharacter();

        Event::fake([ShowGuideQuestCompletedToast::class]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
        $this->character = null;
    }

    public function test_a_character_without_a_current_guide_quest_gets_one_clearing_toast(): void
    {
        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);
        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->assertSame([false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_the_next_quest_with_the_same_readiness_and_requirements_sends_a_toast(): void
    {
        $readyQuest = $this->createGuideQuest(['required_level' => 1]);
        $this->createGuideQuest(['required_level' => 1, 'parent_id' => $readyQuest->id]);

        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->createQuestsCompleted([
            'character_id' => $this->character->id,
            'guide_quest_id' => $readyQuest->id,
        ]);

        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->assertSame([true, true], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_starting_a_batch_craft_that_blocks_the_hand_in_sends_a_toast(): void
    {
        $item = $this->createItem();
        $this->characterFactory->inventoryManagement()->giveItem($item);
        $this->createGuideQuest([
            'required_batch_crafted_items' => [
                ['source' => 'inventory', 'item_id' => $item->id, 'amount' => 1, 'must_be_enchanted' => false],
            ],
        ]);

        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->createBatchCrafting([
            'character_id' => $this->character->id,
            'user_id' => $this->character->user_id,
            'started_at' => now(),
            'completed_at' => null,
        ]);

        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->assertSame([true, false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }

    public function test_a_crafted_item_that_only_moves_the_progress_count_sends_a_toast(): void
    {
        $item = $this->createItem();
        $this->characterFactory->inventoryManagement()->giveItem($item);
        $this->createGuideQuest([
            'required_batch_crafted_items' => [
                ['source' => 'inventory', 'item_id' => $item->id, 'amount' => 3, 'must_be_enchanted' => false],
            ],
        ]);

        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->characterFactory->inventoryManagement()->giveItem($item);

        CharacterProgressChanged::dispatch($this->character->id, $this->character->user_id);

        $this->assertSame([false, false], Event::dispatched(ShowGuideQuestCompletedToast::class)->map(fn (array $arguments): bool => $arguments[0]->showQuestCompleted)->values()->all());
    }
}
