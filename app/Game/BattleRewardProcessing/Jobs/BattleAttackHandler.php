<?php

namespace App\Game\BattleRewardProcessing\Jobs;

use App\Game\Battle\Handlers\BattleEventHandler;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestPriority;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class BattleAttackHandler implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private int $characterId;

    private int $monsterId;

    private bool $isRankBattle;

    /**
     * @param int $characterId
     * @param int $monsterId
     */
    public function __construct(int $characterId, int $monsterId)
    {
        $this->characterId = $characterId;
        $this->monsterId = $monsterId;
    }

    /**
     * Queue the reward for a Monster the Character killed in a manual fight ahead of automated rewards.
     *
     * @param BattleEventHandler $battleEventHandler
     * @return void
     */
    public function handle(BattleEventHandler $battleEventHandler): void
    {
        $battleEventHandler->processMonsterDeath($this->characterId, $this->monsterId, priority: BattleRewardRequestPriority::FIRST);
    }
}
