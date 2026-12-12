<?php

namespace Tests\Unit\Game\GuideQuests\Services;

use App\Game\GuideQuests\Services\GuideQuestReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\Setup\FactionLoyalty\FactionLoyaltyFactory;
use Tests\TestCase;
use Tests\Traits\CreateBatchCrafting;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateGuideQuest;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateQuestsCompleted;

class GuideQuestReadinessServiceTest extends TestCase
{
    use CreateBatchCrafting, CreateCharacterAutomation, CreateGameMap, CreateGuideQuest, CreateItem, CreateQuestsCompleted, RefreshDatabase;

    private ?GuideQuestReadinessService $service;

    private ?CharacterFactory $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = resolve(GuideQuestReadinessService::class);
        $this->character = (new CharacterFactory)->createBaseCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->service = null;
        $this->character = null;
    }

    public function test_completed_quest_cannot_be_handed_in(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest(['required_level' => 1]);
        $this->createQuestsCompleted([
            'character_id' => $character->id,
            'guide_quest_id' => $quest->id,
        ]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_exploration_blocks_hand_in(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest(['required_level' => 1]);
        $this->createCharacterAutomation(['character_id' => $character->id]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_exploration_is_ignored_when_requested(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest(['required_level' => 1]);
        $this->createCharacterAutomation(['character_id' => $character->id]);

        $this->assertTrue($this->service->canHandIn($character, $quest, true));
    }

    public function test_active_batch_crafting_blocks_a_batch_item_requirement(): void
    {
        $item = $this->createItem();
        $character = $this->character->givePlayerLocation()->inventoryManagement()->giveItem($item)->getCharacter();
        $quest = $this->createGuideQuest([
            'required_batch_crafted_items' => [
                ['source' => 'inventory', 'item_id' => $item->id, 'amount' => 1, 'must_be_enchanted' => false],
            ],
        ]);
        $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'started_at' => now(),
            'completed_at' => null,
        ]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_finished_batch_crafting_allows_a_batch_item_requirement(): void
    {
        $item = $this->createItem();
        $character = $this->character->givePlayerLocation()->inventoryManagement()->giveItem($item)->getCharacter();
        $quest = $this->createGuideQuest([
            'required_batch_crafted_items' => [
                ['source' => 'inventory', 'item_id' => $item->id, 'amount' => 1, 'must_be_enchanted' => false],
            ],
        ]);
        $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'started_at' => now()->subHour(),
            'completed_at' => now(),
        ]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_active_batch_crafting_does_not_block_a_quest_without_a_batch_item_requirement(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest(['required_level' => 1]);
        $this->createBatchCrafting([
            'character_id' => $character->id,
            'user_id' => $character->user_id,
            'started_at' => now(),
            'completed_at' => null,
        ]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_not_being_pledged_to_a_faction_blocks_hand_in_when_every_other_requirement_is_met(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'must_be_pledged_to_faction' => true,
        ]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_being_pledged_to_a_faction_allows_hand_in(): void
    {
        $character = (new FactionLoyaltyFactory)->setUp($this->character->givePlayerLocation()->getCharacter())->getCharacter();
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'must_be_pledged_to_faction' => true,
        ]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_assisting_an_npc_allows_hand_in(): void
    {
        $character = (new FactionLoyaltyFactory)->setUp($this->character->givePlayerLocation()->getCharacter())->getCharacter();
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'must_be_assisting_npc' => true,
        ]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_not_assisting_an_npc_blocks_hand_in_when_every_other_requirement_is_met(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'must_be_assisting_npc' => true,
        ]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_a_different_map_blocks_hand_in_when_every_other_requirement_is_met(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $otherMap = $this->createGameMap(['name' => 'OtherMap'.uniqid(), 'default' => false]);
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'be_on_game_map' => $otherMap->id,
        ]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_being_on_the_required_map_allows_hand_in(): void
    {
        $this->createGameMap(['name' => 'Surface', 'default' => true]);
        $requiredMap = $this->createGameMap(['name' => 'RequiredMap'.uniqid(), 'default' => false]);
        $character = $this->character->givePlayerLocation(gameMap: $requiredMap)->getCharacter();
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'be_on_game_map' => $requiredMap->id,
        ]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_a_missing_secondary_quest_item_blocks_hand_in_when_every_other_requirement_is_met(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $questItem = $this->createItem(['type' => 'quest']);
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'secondary_quest_item_id' => $questItem->id,
        ]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }

    public function test_holding_the_secondary_quest_item_allows_hand_in(): void
    {
        $questItem = $this->createItem(['type' => 'quest']);
        $character = $this->character->givePlayerLocation()->inventoryManagement()->giveItem($questItem)->getCharacter();
        $quest = $this->createGuideQuest([
            'required_level' => 1,
            'secondary_quest_item_id' => $questItem->id,
        ]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_met_level_allows_hand_in(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest(['required_level' => 1]);

        $this->assertTrue($this->service->canHandIn($character, $quest));
    }

    public function test_unmet_level_blocks_hand_in(): void
    {
        $character = $this->character->givePlayerLocation()->getCharacter();
        $quest = $this->createGuideQuest(['required_level' => 2]);

        $this->assertFalse($this->service->canHandIn($character, $quest));
    }
}
