<?php

namespace App\Game\Battle\Listeners;

use App\Game\Battle\Events\AttackTimeOutEvent;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Battle\Jobs\AttackTimeOutJob;
use App\Game\Character\Builders\InformationBuilders\CharacterStatBuilder;
use Exception;

class AttackTimeOutListener
{
    /**
     * @param CharacterStatBuilder $characterStatBuilder
     */
    public function __construct(private readonly CharacterStatBuilder $characterStatBuilder) {}

    /**
     * Start the character's attack timeout, shortened by their fight timeout modifier, and queue its end.
     *
     * @param AttackTimeOutEvent $event
     * @return void
     *
     * @throws Exception
     */
    public function handle(AttackTimeOutEvent $event): void
    {
        $time = $event->character->is_dead ? 20 : 10;

        if ($time === 10) {
            $time = $time - (5 * $this->characterStatBuilder->setCharacter($event->character)->buildTimeOutModifier('fight_time_out'));
        }

        if ($time < 5) {
            $time = 5;
        }

        $timeInMilliseconds = (int) round($time * 1000);

        $event->character->update([
            'can_attack' => false,
            'can_attack_again_at' => now()->addMilliseconds($timeInMilliseconds),
        ]);

        event(new UpdateCharacterStatus($event->character, attackCooldownSecondsOverride: $time));

        AttackTimeOutJob::dispatch($event->character)->delay(now()->addMilliseconds($timeInMilliseconds));
    }
}
