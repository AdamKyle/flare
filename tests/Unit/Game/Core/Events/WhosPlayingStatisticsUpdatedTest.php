<?php

namespace Tests\Unit\Game\Core\Events;

use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Tests\TestCase;

class WhosPlayingStatisticsUpdatedTest extends TestCase
{
    public function test_broadcasts_the_public_whos_playing_statistics_contract(): void
    {
        $event = new WhosPlayingStatisticsUpdated();

        $this->assertSame('whos-playing-statistics', $event->broadcastOn()->name);
        $this->assertSame('whos.playing.statistics.updated', $event->broadcastAs());
        $this->assertSame([], $event->broadcastWith());
    }
}
