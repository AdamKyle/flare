<?php

namespace Tests\Unit\Game\Core\Listeners;

use App\Flare\Models\InventorySet;
use App\Game\Core\Events\UpdateBaseCharacterInformation;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateAlchemyBagSlot;
use Tests\Traits\CreateItem;

class UpdateCharacterInventoryCountListenerTest extends TestCase
{
    use CreateAlchemyBagSlot, CreateItem, RefreshDatabase;

    private ?CharacterFactory $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_bag_count_update_is_sent_on_the_character_channel_with_only_the_bag_counts(): void
    {
        Event::fake([UpdateBaseCharacterInformation::class]);

        $this->character->inventoryManagement()
            ->giveItem($this->createItem(['type' => 'weapon']))
            ->giveItem($this->createItem(['type' => 'body']));
        $this->character->gemBagManagement()->assignGemsToBag(3, 1);

        $character = $this->character->getCharacter();

        $this->createAlchemyBagSlot([
            'alchemy_bag_id' => $character->alchemyBag->id,
            'character_id' => $character->id,
            'item_id' => $this->createItem(['type' => 'alchemy', 'can_stack' => true])->id,
            'amount' => 1,
        ]);

        $character = $character->refresh();

        event(new UpdateCharacterInventoryCountEvent($character));

        Event::assertDispatched(UpdateBaseCharacterInformation::class, function (UpdateBaseCharacterInformation $event) use ($character) {
            return $event->character === [
                'inventory_count' => [
                    'inventory_max' => $character->inventory_max,
                    'inventory_count' => 2,
                    'inventory_bag_count' => 2,
                    'alchemy_item_count' => 1,
                    'alchemy_bag_count' => 1,
                    'alchemy_bag_limit' => $character->alchemy_bag_limit,
                    'is_alchemy_bag_full' => false,
                    'gem_bag_count' => 3,
                    'gem_bag_limit' => $character->gem_bag_limit,
                    'is_gem_bag_full' => false,
                    'crafted_items_set_count' => 0,
                    'crafted_items_set_max' => InventorySet::BATCH_CRAFTING_MAX_SLOTS,
                ],
            ];
        });
    }
}
