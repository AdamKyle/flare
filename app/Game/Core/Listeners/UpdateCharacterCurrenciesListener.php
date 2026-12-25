<?php

namespace App\Game\Core\Listeners;

use App\Game\Character\CharacterSheet\Transformers\CharacterCurrenciesTransformer;
use App\Game\Core\Events\UpdateBaseCharacterInformation;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use League\Fractal\Manager;
use League\Fractal\Resource\Item;

class UpdateCharacterCurrenciesListener
{
    /**
     * @param Manager $manager
     * @param CharacterCurrenciesTransformer $characterCurrenciesTransformer
     */
    public function __construct(
        private readonly Manager $manager,
        private readonly CharacterCurrenciesTransformer $characterCurrenciesTransformer,
    ) {}

    /**
     * Send the character's current currencies on the character update channel.
     *
     * @param UpdateCharacterCurrenciesEvent $event
     * @return void
     */
    public function handle(UpdateCharacterCurrenciesEvent $event): void
    {
        $characterCurrencies = new Item($event->character, $this->characterCurrenciesTransformer);
        $characterCurrencies = $this->manager->createData($characterCurrencies)->toArray();

        broadcast(new UpdateBaseCharacterInformation($event->character->user, $characterCurrencies));
    }
}
