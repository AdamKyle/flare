<?php

namespace App\Game\Info\WhosPlaying\Contracts;

use App\Game\Info\WhosPlaying\Values\OnlineMapPlayersPage;

interface OnlineMapPlayersQuery
{
    /**
     * Return one page of the characters online on a game map other than the excluded one, filtered by name when a search text is given, with the total of every match.
     *
     * @param int $gameMapId
     * @param int $excludedCharacterId
     * @param string|null $search
     * @param int $page
     * @param int $perPage
     * @return OnlineMapPlayersPage
     */
    public function players(int $gameMapId, int $excludedCharacterId, ?string $search = null, int $page = 1, int $perPage = 10): OnlineMapPlayersPage;
}
