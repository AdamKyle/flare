<?php

namespace App\Game\GuideQuests\Jobs;

use App\Game\GuideQuests\Services\GuideQuestProgressCheckService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class CheckGuideQuestProgress implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $uniqueFor = 180;

    /**
     * @param int $characterId
     */
    public function __construct(private readonly int $characterId) {}

    /**
     * Check whether the Character has a Guide Quest ready to hand in.
     *
     * @param GuideQuestProgressCheckService $guideQuestProgressCheckService
     * @return void
     */
    public function handle(GuideQuestProgressCheckService $guideQuestProgressCheckService): void
    {
        $guideQuestProgressCheckService->checkCharacter($this->characterId);
    }

    /**
     * Return the Character-scoped uniqueness identity for queued Guide Quest checks.
     *
     * @return string
     */
    public function uniqueId(): string
    {
        return 'guide-quest-progress:'.$this->characterId;
    }
}
