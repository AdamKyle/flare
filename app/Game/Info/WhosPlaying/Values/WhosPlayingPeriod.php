<?php

namespace App\Game\Info\WhosPlaying\Values;

enum WhosPlayingPeriod: int
{
    case NOW = 0;
    case LAST_SEVEN_DAYS = 7;
    case LAST_FOURTEEN_DAYS = 14;
    case LAST_MONTH = 31;

    /**
     * Determine whether the period means who is online right now.
     *
     * @return bool
     */
    public function isNow(): bool
    {
        return $this === self::NOW;
    }
}
