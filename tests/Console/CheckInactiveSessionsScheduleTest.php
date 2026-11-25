<?php

namespace Tests\Console;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class CheckInactiveSessionsScheduleTest extends TestCase
{
    public function test_checks_for_inactive_sessions_every_minute(): void
    {
        $events = collect(resolve(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command, 'check:inactive-sessions'));

        $this->assertCount(1, $events);
        $this->assertSame('* * * * *', $events->first()->expression);
        $this->assertFalse($events->first()->isRepeatable());
    }
}
