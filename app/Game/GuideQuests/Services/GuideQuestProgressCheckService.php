<?php

namespace App\Game\GuideQuests\Services;

use App\Flare\Models\Character;
use App\Game\GuideQuests\Events\ShowGuideQuestCompletedToast;
use Illuminate\Support\Facades\Cache;

class GuideQuestProgressCheckService
{
    /**
     * @param GuideQuestService $guideQuestService
     */
    public function __construct(private readonly GuideQuestService $guideQuestService) {}

    /**
     * Tell the Character's user when the current Guide Quest progress differs from the last progress sent.
     *
     * @param int $characterId
     * @return void
     */
    public function checkCharacter(int $characterId): void
    {
        $character = Character::with('user')->find($characterId);

        if (is_null($character) || ! $character->user->guide_enabled) {
            return;
        }

        $guideQuestData = $this->guideQuestService->fetchQuestForCharacter($character);

        if (! $this->storeChangedProgressSnapshot($characterId, $guideQuestData)) {
            return;
        }

        ShowGuideQuestCompletedToast::dispatch(
            $character->user,
            collect($guideQuestData['can_hand_in'])->contains('can_hand_in', true),
        );
    }

    /**
     * Store the Guide Quest progress snapshot when it differs from the last one sent.
     *
     * @param int $characterId
     * @param array $guideQuestData
     * @return bool
     */
    private function storeChangedProgressSnapshot(int $characterId, array $guideQuestData): bool
    {
        $snapshot = [
            'can_hand_in' => $guideQuestData['can_hand_in'],
            'completed_requirements' => $guideQuestData['completed_requirements'],
        ];
        $cacheKey = 'guide-quest-progress-snapshot-'.$characterId;

        if (Cache::get($cacheKey) === $snapshot) {
            return false;
        }

        Cache::put($cacheKey, $snapshot, now()->addDay());

        return true;
    }
}
