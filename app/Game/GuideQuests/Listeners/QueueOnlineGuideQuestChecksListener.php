<?php

namespace App\Game\GuideQuests\Listeners;

use App\Flare\Models\Character;
use App\Flare\Services\UserOnlineService;
use App\Game\GuideQuests\Jobs\CheckGuideQuestProgress;

class QueueOnlineGuideQuestChecksListener
{
    /**
     * @param UserOnlineService $userOnlineService
     */
    public function __construct(private readonly UserOnlineService $userOnlineService) {}

    /**
     * Queue a Guide Quest progress check for every Character that is online.
     *
     * @return void
     */
    public function handle(): void
    {
        $onlineUserIds = $this->userOnlineService->getUsersOnline()->pluck('id');

        Character::whereIn('user_id', $onlineUserIds)
            ->pluck('id')
            ->each(fn (int $characterId) => CheckGuideQuestProgress::dispatch($characterId));
    }
}
