<?php

namespace App\Game\Info\WhosPlaying\Values;

class OnlineMapPlayersPage
{
    /**
     * @param array $players
     * @param int $total
     */
    public function __construct(
        public readonly array $players,
        public readonly int $total,
    ) {}
}
