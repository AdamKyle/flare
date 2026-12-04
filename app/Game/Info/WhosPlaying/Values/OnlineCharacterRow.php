<?php

namespace App\Game\Info\WhosPlaying\Values;

use Carbon\CarbonImmutable;

class OnlineCharacterRow
{
    /**
     * @param string $email
     * @param string $characterName
     * @param int $level
     * @param string|null $map
     * @param CarbonImmutable $loggedInAt
     * @param CarbonImmutable $lastActivity
     * @param CarbonImmutable $lastHeartBeat
     */
    public function __construct(
        public readonly string $email,
        public readonly string $characterName,
        public readonly int $level,
        public readonly ?string $map,
        public readonly CarbonImmutable $loggedInAt,
        public readonly CarbonImmutable $lastActivity,
        public readonly CarbonImmutable $lastHeartBeat,
    ) {}
}
