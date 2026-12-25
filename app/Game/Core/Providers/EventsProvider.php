<?php

namespace App\Game\Core\Providers;

use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Character\CharacterSheet\Listeners\UpdateCharacterBaseDetailsListener;
use App\Game\Core\Events\CraftedItemTimeOutEvent;
use App\Game\Core\Events\DropsCheckEvent;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use App\Game\Core\Listeners\CraftedItemTimeOutListener;
use App\Game\Core\Listeners\DropsCheckListener;
use App\Game\Core\Listeners\UpdateCharacterCurrenciesListener;
use App\Game\Core\Listeners\UpdateCharacterInventoryCountListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventsProvider extends ServiceProvider
{
    /**
     * The Core event to listener map; protected because the parent EventServiceProvider declares it.
     *
     * @var array
     */
    protected $listen = [

        // When the character levels up, update the top bar.
        UpdateCharacterBaseDetailsEvent::class => [
            UpdateCharacterBaseDetailsListener::class,
        ],

        // When the character currencies updates.
        UpdateCharacterCurrenciesEvent::class => [
            UpdateCharacterCurrenciesListener::class,
        ],

        // When the count of the inventory updates.
        UpdateCharacterInventoryCountEvent::class => [
            UpdateCharacterInventoryCountListener::class,
        ],

        // When you craft an item.
        CraftedItemTimeOutEvent::class => [
            CraftedItemTimeOutListener::class,
        ],

        // Assign them to the character.
        DropsCheckEvent::class => [
            DropsCheckListener::class,
        ],
    ];
}
