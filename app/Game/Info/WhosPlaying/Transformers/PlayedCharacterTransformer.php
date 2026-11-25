<?php

namespace App\Game\Info\WhosPlaying\Transformers;

use App\Flare\Models\UserLoginDuration;
use League\Fractal\TransformerAbstract;

class PlayedCharacterTransformer extends TransformerAbstract
{
    /**
     * Transform the time a character played over a period into the public character row.
     *
     * @param UserLoginDuration $played
     * @return array
     */
    public function transform(UserLoginDuration $played): array
    {
        $character = $played->user->character;

        return [
            'name' => $character->name,
            'level' => $character->level,
            'map' => $character->map?->gameMap?->name,
            'currently_exploring' => false,
            'duration' => $played->total_duration,
            'last_activity' => $played->last_activity->toIso8601String(),
        ];
    }
}
