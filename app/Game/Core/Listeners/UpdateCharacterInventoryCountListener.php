<?php

namespace App\Game\Core\Listeners;

use App\Game\Character\CharacterInventory\Transformers\CharacterInventoryCountTransformer;
use App\Game\Core\Events\UpdateBaseCharacterInformation;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use League\Fractal\Manager;
use League\Fractal\Resource\Item;

class UpdateCharacterInventoryCountListener
{
    /**
     * @param Manager $manager
     * @param CharacterInventoryCountTransformer $characterInventoryCountTransformer
     */
    public function __construct(
        private readonly Manager $manager,
        private readonly CharacterInventoryCountTransformer $characterInventoryCountTransformer,
    ) {}

    /**
     * Send the character's current bag counts on the character update channel.
     *
     * @param UpdateCharacterInventoryCountEvent $event
     * @return void
     */
    public function handle(UpdateCharacterInventoryCountEvent $event): void
    {
        $characterInventoryCount = new Item($event->character, $this->characterInventoryCountTransformer);
        $characterInventoryCount = $this->manager->createData($characterInventoryCount)->toArray();

        broadcast(new UpdateBaseCharacterInformation($event->character->user, [
            'data' => ['inventory_count' => $characterInventoryCount['data']],
        ]));
    }
}
