<?php

namespace App\Game\Maps\Transformers;

use App\Game\Info\WhosPlaying\Values\OnlineMapPlayer;
use League\Fractal\TransformerAbstract;

class MapPlayerTransformer extends TransformerAbstract
{
    /**
     * Transform an online map player into the row shown in the players on this map list.
     *
     * @param OnlineMapPlayer $player
     * @return array
     */
    public function transform(OnlineMapPlayer $player): array
    {
        return [
            'name' => $player->name,
            'level' => $player->level,
            'x_position' => $player->x,
            'y_position' => $player->y,
            'is_idle' => $player->isIdle,
        ];
    }
}
