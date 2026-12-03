<?php

namespace App\Game\Info\WhosPlaying\Contracts;

use App\Game\Info\WhosPlaying\Values\OnlineMapPlayersPage;

interface OnlineMapPlayersQuery
{
    /**
     * Return the characters online on a game map, leaving the excluded character out and, when a search text is given, keeping only names that contain it.
     *
     * @param int $gameMapId
     * @param int $excludedCharacterId
     * @param string|null $search
     * @return OnlineMapPlayersPage
     */
    public function players(int $gameMapId, int $excludedCharacterId, ?string $search = null): OnlineMapPlayersPage;
}
