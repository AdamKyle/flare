<?php

namespace App\Game\Info\WhosPlaying\Values;

enum WhosPlayingPeriod: int
{
    case Now = 0;
    case LastSevenDays = 7;
    case LastFourteenDays = 14;
    case LastMonth = 31;

    /**
     * Determine whether the period means who is online right now.
     *
     * @return bool
     */
    public function isNow(): bool
    {
        return $this === self::Now;
    }
}
