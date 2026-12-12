<?php

namespace App\Game\GuideQuests\Listeners;

use App\Game\GuideQuests\Jobs\CheckGuideQuestProgress;
use App\Game\Info\WhosPlaying\Contracts\OnlineCharacterIdsQuery;

class QueueOnlineGuideQuestChecksListener
{
    /**
     * @param OnlineCharacterIdsQuery $onlineCharacterIdsQuery
     */
    public function __construct(private readonly OnlineCharacterIdsQuery $onlineCharacterIdsQuery) {}

    /**
     * Queue a Guide Quest progress check for every Character that is online.
     *
     * @return void
     */
    public function handle(): void
    {
        foreach ($this->onlineCharacterIdsQuery->characterIds() as $characterId) {
            CheckGuideQuestProgress::dispatch($characterId);
        }
    }
}
