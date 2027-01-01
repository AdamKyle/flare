<?php

namespace App\Game\Automation\Services;

use App\Flare\Models\Character;
use App\Game\Automation\Contracts\AutomationActionRestrictions;

class AutomationActionRestrictionService implements AutomationActionRestrictions
{
    /**
     * @param AutomationRestrictionService $automationRestrictionService
     */
    public function __construct(
        private readonly AutomationRestrictionService $automationRestrictionService,
    ) {}

    /**
     * Return the player-facing message blocking each client-gated action, or null where the action is allowed.
     *
     * @param Character $character
     * @return array
     */
    public function messagesFor(Character $character): array
    {
        return [
            'teleport' => $this->messageFor($character, AutomationRestrictionService::TELEPORT),
            'set_sail' => $this->messageFor($character, AutomationRestrictionService::SET_SAIL),
            'traverse' => $this->messageFor($character, AutomationRestrictionService::TRAVERSE),
            'class_ranks' => $this->messageFor($character, AutomationRestrictionService::CLASS_RANKS),
            'player_skills' => $this->messageFor($character, AutomationRestrictionService::PLAYER_SKILLS),
        ];
    }

    /**
     * Return the message of the automation blocking the action, or null when nothing blocks it.
     *
     * @param Character $character
     * @param string $action
     * @return ?string
     */
    private function messageFor(Character $character, string $action): ?string
    {
        return $this->automationRestrictionService->blockedContext($character, $action)['message'] ?? null;
    }
}
