<?php

namespace App\Game\GuideQuests\Services;

use App\Flare\Models\Character;
use App\Game\GuideQuests\Events\ShowGuideQuestCompletedToast;

class GuideQuestProgressCheckService
{
    /**
     * @param GuideQuestService $guideQuestService
     */
    public function __construct(private readonly GuideQuestService $guideQuestService) {}

    /**
     * Tell the Character's user when a current Guide Quest can be handed in.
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

        if (! collect($guideQuestData['can_hand_in'])->contains('can_hand_in', true)) {
            return;
        }

        ShowGuideQuestCompletedToast::dispatch($character->user, true);
    }
}
