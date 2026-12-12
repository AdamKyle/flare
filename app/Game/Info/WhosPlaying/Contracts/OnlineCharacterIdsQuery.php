<?php

namespace App\Game\Info\WhosPlaying\Contracts;

interface OnlineCharacterIdsQuery
{
    /**
     * Return the id of every character online right now from its latest open session.
     *
     * @return array
     */
    public function characterIds(): array;
}
