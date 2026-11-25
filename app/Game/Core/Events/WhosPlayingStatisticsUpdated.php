<?php

namespace App\Game\Core\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhosPlayingStatisticsUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Broadcast on the public Who's Playing channel.
     *
     * @return Channel
     */
    public function broadcastOn(): Channel
    {
        return new Channel('whos-playing-statistics');
    }

    /**
     * Name the Who's Playing statistics broadcast event.
     *
     * @return string
     */
    public function broadcastAs(): string
    {
        return 'whos.playing.statistics.updated';
    }

    /**
     * Return the empty Who's Playing statistics broadcast payload.
     *
     * @return array
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
