<?php

namespace App\Game\Info\WhosPlaying\Contracts;

use App\Game\Info\WhosPlaying\Values\OnlineMapPlayersPage;

interface OnlineMapPlayersQuery
{
    /**
     * Return the characters online on a game map, leaving the excluded character out.
     *
     * @param int $gameMapId
     * @param int $excludedCharacterId
     * @return OnlineMapPlayersPage
     */
    public function players(int $gameMapId, int $excludedCharacterId): OnlineMapPlayersPage;
}
