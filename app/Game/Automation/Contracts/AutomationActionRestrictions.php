<?php

namespace App\Game\Automation\Contracts;

use App\Flare\Models\Character;
use App\Game\Automation\Services\AutomationActionRestrictionService;
use Illuminate\Container\Attributes\Bind;

#[Bind(AutomationActionRestrictionService::class)]
interface AutomationActionRestrictions
{
    /**
     * Return the player-facing message blocking each client-gated action, or null where the action is allowed.
     *
     * @param Character $character
     * @return array
     */
    public function messagesFor(Character $character): array;
}
