<?php

namespace App\Game\Info\WhosPlaying\Values;

class OnlineMapPlayer
{
    /**
     * @param string $name
     * @param int $level
     * @param int $x
     * @param int $y
     * @param bool $isIdle
     */
    public function __construct(
        public readonly string $name,
        public readonly int $level,
        public readonly int $x,
        public readonly int $y,
        public readonly bool $isIdle,
    ) {}
}
