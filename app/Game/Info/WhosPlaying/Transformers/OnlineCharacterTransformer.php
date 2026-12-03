<?php

namespace App\Game\Info\WhosPlaying\Transformers;

use App\Flare\Models\UserLoginDuration;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPresence;
use League\Fractal\TransformerAbstract;

class OnlineCharacterTransformer extends TransformerAbstract
{
    /**
     * Transform an open session into the public row for a character who is online right now.
     *
     * @param UserLoginDuration $login
     * @return array
     */
    public function transform(UserLoginDuration $login): array
    {
        $character = $login->user->character;

        return [
            'name' => $character->name,
            'level' => $character->level,
            'map' => $character->map?->gameMap?->name,
            'currently_exploring' => $character->is_auto_battling,
            'duration' => now()->timestamp - $login->logged_in_at->timestamp,
            'last_activity' => $login->last_activity->toIso8601String(),
            'is_idle' => $login->last_activity->lt(WhosPlayingPresence::idleBefore()),
        ];
    }
}
