<?php

namespace App\Game\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

class CharacterProgressChanged
{
    use Dispatchable;

    /**
     * @param int $characterId
     * @param int $userId
     */
    public function __construct(
        public readonly int $characterId,
        public readonly int $userId,
    ) {}
}
