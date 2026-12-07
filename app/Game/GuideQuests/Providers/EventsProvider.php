<?php

namespace App\Game\GuideQuests\Providers;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\GuideQuests\Listeners\QueueGuideQuestProgressCheckListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventsProvider extends ServiceProvider
{
    // Protected because Laravel's EventServiceProvider declares $listen as protected.
    protected $listen = [
        CharacterProgressChanged::class => [
            QueueGuideQuestProgressCheckListener::class,
        ],
    ];
}
