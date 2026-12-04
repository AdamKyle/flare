<?php

namespace App\Game\Info\WhosPlaying\Contracts;

interface OnlineCharactersQuery
{
    /**
     * Return every character online right now from its latest open session, the most recent login first.
     *
     * @return array
     */
    public function characters(): array;
}
