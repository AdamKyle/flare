<?php

namespace App\Game\Kingdoms\Handlers;

use App\Flare\Models\Kingdom;
use App\Flare\Models\User;
use App\Game\Core\Traits\KingdomCache;
use App\Game\Kingdoms\Events\UpdateGlobalMap;

class GiveKingdomsToNpcHandler
{
    use KingdomCache;

    /**
     * Give a single kingdom to the NPC.
     */
    public function giveKingdomToNPC(Kingdom $kingdom): void
    {
        $character = $kingdom->character;

        $this->removeKingdomFromCache($character, $kingdom);

        $kingdom->update([
            'character_id' => null,
            'npc_owned' => true,
            'current_morale' => 0.01,
            'is_capital' => false,
        ]);

        event(new UpdateGlobalMap($character));
    }

    /**
     * Give all users kingdoms to the NPC.
     */
    public function giveKingdoms(User $user): void
    {
        $character = $user->character;
        $kingdoms = $character->kingdoms;

        if ($kingdoms->isEmpty()) {
            return;
        }

        foreach ($kingdoms as $kingdom) {
            $kingdom->update([
                'character_id' => null,
                'npc_owned' => true,
                'current_morale' => 0.01,
                'is_capital' => false,
            ]);
        }

        $this->rebuildCharacterKingdomCache($character);

        event(new UpdateGlobalMap($character));
    }
}
