<?php

namespace App\Game\Kingdoms\Handlers\Traits;

use App\Flare\Models\Character;
use App\Flare\Models\Kingdom;
use App\Game\Core\Traits\KingdomCache;
use App\Game\Kingdoms\Events\AddKingdomToMap;
use App\Game\Kingdoms\Events\UpdateGlobalMap;
use App\Game\Kingdoms\Events\UpdateNPCKingdoms;
use App\Game\Messages\Events\GlobalMessageEvent;

trait DestroyKingdom
{
    use KingdomCache;

    /**
     * Destroy the kingdom with its queues, units and buildings, announce it, and refresh the maps and the owner's kingdoms.
     *
     * @param Kingdom $kingdom
     * @param ?Character $character
     * @return void
     */
    public function destroyKingdom(Kingdom $kingdom, ?Character $character = null): void
    {
        $xPosition = $kingdom->x_position;
        $yPosition = $kingdom->y_position;
        $gameMap = $kingdom->gameMap;

        $kingdom->buildingsQueue()->delete();
        $kingdom->unitsMovementQueue()->delete();
        $kingdom->incomingUnitsMovementQueue()->delete();
        $kingdom->unitsQueue()->delete();
        $kingdom->unitRecruitmentQueue()->delete();
        $kingdom->units()->delete();
        $kingdom->buildings()->delete();

        $kingdom->refresh()->delete();

        event(new GlobalMessageEvent('A kingdom at: (X/Y) '.
            $xPosition.'/'.$yPosition.' on '.
            $gameMap->name.' Plane has crumbled to the earth clearing up space for a new kingdom'
        ));

        if (! is_null($character)) {
            $character = $character->refresh();

            $this->rebuildCharacterKingdomCache($character);

            event(new UpdateGlobalMap($character));
            event(new AddKingdomToMap($character));
        }

        if (is_null($character)) {
            event(new UpdateNPCKingdoms($gameMap));
        }
    }
}
