<?php

namespace App\Game\Character\Builders\AttackBuilders\Handler;

use App\Flare\Models\Character;
use App\Game\Character\Builders\AttackBuilders\Services\BuildCharacterAttackTypes;
use Psr\SimpleCache\InvalidArgumentException;

class UpdateCharacterAttackTypesHandler
{
    /**
     * @param BuildCharacterAttackTypes $buildCharacterAttackTypes
     */
    public function __construct(private readonly BuildCharacterAttackTypes $buildCharacterAttackTypes) {}

    /**
     * Rebuild the Character's cached attack types.
     *
     * @param Character $character
     * @param bool $ignoreReductions
     * @return void
     *
     * @throws InvalidArgumentException
     */
    public function updateCache(Character $character, bool $ignoreReductions = false): void
    {
        $this->buildCharacterAttackTypes->buildCache($character, $ignoreReductions);
    }
}
