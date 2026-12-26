<?php

namespace App\Game\Battle\Jobs;

use App\Flare\Models\Character;
use App\Game\Battle\Events\UpdateCharacterStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AttackTimeOutJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param Character $character
     */
    public function __construct(private readonly Character $character) {}

    /**
     * Let the character attack again once the attack timeout has run out and send their new status.
     *
     * @return void
     */
    public function handle(): void
    {
        $this->character->update([
            'can_attack' => true,
            'can_attack_again_at' => null,
        ]);

        event(new UpdateCharacterStatus($this->character->refresh()));
    }
}
