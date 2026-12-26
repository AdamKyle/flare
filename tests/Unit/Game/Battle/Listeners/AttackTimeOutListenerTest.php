<?php

namespace Tests\Unit\Game\Battle\Listeners;

use App\Game\Battle\Events\AttackTimeOutEvent;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Battle\Jobs\AttackTimeOutJob;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameSkill;

class AttackTimeOutListenerTest extends TestCase
{
    use CreateGameSkill, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_forty_nine_point_nine_five_percent_fight_timeout_modifier_waits_about_seven_point_five_seconds(): void
    {
        Event::fake([UpdateCharacterStatus::class]);
        Queue::fake([AttackTimeOutJob::class]);

        $now = Carbon::parse('2026-01-01 12:00:00');

        Carbon::setTestNow($now);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->assignSkill($this->createGameSkill(['name' => 'Fight Timeout Training', 'fight_time_out_mod_bonus_per_level' => 0.4995]))
            ->givePlayerLocation()
            ->getCharacter();

        event(new AttackTimeOutEvent($character));

        $this->assertFalse($character->refresh()->can_attack);
        Queue::assertPushed(AttackTimeOutJob::class, function (AttackTimeOutJob $job) use ($now): bool {
            return abs($job->delay->diffInMilliseconds($now, true) - 7500) <= 5;
        });
    }

    public function test_one_hundred_percent_fight_timeout_modifier_waits_five_seconds(): void
    {
        Event::fake([UpdateCharacterStatus::class]);
        Queue::fake([AttackTimeOutJob::class]);

        $now = Carbon::parse('2026-01-01 12:00:00');

        Carbon::setTestNow($now);

        $character = (new CharacterFactory)->createBaseCharacter()
            ->assignSkill($this->createGameSkill(['name' => 'Fight Timeout Training', 'fight_time_out_mod_bonus_per_level' => 1.0]))
            ->givePlayerLocation()
            ->getCharacter();

        event(new AttackTimeOutEvent($character));

        $this->assertFalse($character->refresh()->can_attack);
        Queue::assertPushed(AttackTimeOutJob::class, function (AttackTimeOutJob $job) use ($now): bool {
            return $job->delay->equalTo($now->copy()->addSeconds(5));
        });
    }

    public function test_dead_character_waits_twenty_seconds(): void
    {
        Event::fake([UpdateCharacterStatus::class]);
        Queue::fake([AttackTimeOutJob::class]);

        $now = Carbon::parse('2026-01-01 12:00:00');

        Carbon::setTestNow($now);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $character->update(['is_dead' => true]);

        event(new AttackTimeOutEvent($character->refresh()));

        $this->assertFalse($character->refresh()->can_attack);
        Queue::assertPushed(AttackTimeOutJob::class, function (AttackTimeOutJob $job) use ($now): bool {
            return $job->delay->equalTo($now->copy()->addSeconds(20));
        });
    }
}
