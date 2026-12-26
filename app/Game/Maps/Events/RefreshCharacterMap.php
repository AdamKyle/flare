<?php

namespace App\Game\Maps\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class RefreshCharacterMap implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param int $userId
     */
    public function __construct(public readonly int $userId) {}

    /**
     * Broadcast on the user's private map refresh channel.
     *
     * @return PrivateChannel
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('refresh-character-map-'.$this->userId);
    }
}
