<?php

namespace App\Game\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

class CharacterProgressChanged
{
    use Dispatchable;

    /**
     * @param int $characterId
     */
    public function __construct(public readonly int $characterId) {}
}
