<?php

namespace App\Game\GuideQuests\Listeners;

use App\Game\Core\Events\CharacterProgressChanged;
use App\Game\GuideQuests\Jobs\CheckGuideQuestProgress;

class QueueGuideQuestProgressCheckListener
{
    /**
     * Queue a Guide Quest progress check for the Character whose progress changed.
     *
     * @param CharacterProgressChanged $event
     * @return void
     */
    public function handle(CharacterProgressChanged $event): void
    {
        CheckGuideQuestProgress::dispatch($event->characterId);
    }
}
