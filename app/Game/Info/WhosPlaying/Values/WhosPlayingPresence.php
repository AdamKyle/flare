<?php

namespace App\Game\Info\WhosPlaying\Values;

use Illuminate\Support\Carbon;

class WhosPlayingPresence
{
    /**
     * Resolve the whole-second moment before which a last activity makes an online character idle.
     *
     * @return Carbon
     */
    public static function idleBefore(): Carbon
    {
        return now()->startOfSecond()->subMinutes(config('whos_playing.idle_after_minutes'));
    }
}
