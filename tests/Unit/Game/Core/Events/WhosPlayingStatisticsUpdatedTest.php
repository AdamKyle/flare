<?php

namespace Tests\Unit\Game\Core\Events;

use App\Game\Core\Events\WhosPlayingStatisticsUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhosPlayingStatisticsUpdatedTest extends TestCase
{
    use RefreshDatabase;

    public function test_broadcasts_an_empty_payload(): void
    {
        $event = new WhosPlayingStatisticsUpdated();

        $this->assertSame([], $event->broadcastWith());
    }
}
