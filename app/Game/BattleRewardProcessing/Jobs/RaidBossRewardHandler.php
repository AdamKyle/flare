<?php

namespace App\Game\BattleRewardProcessing\Jobs;

use App\Flare\Models\Character;
use App\Flare\Models\Item;
use App\Flare\Models\Location;
use App\Flare\Models\Monster;
use App\Flare\Models\Raid;
use App\Flare\Models\RaidBoss;
use App\Flare\Models\RaidBossParticipation;
use App\Game\Battle\Concerns\HandleGivingAncestorItem;
use App\Game\Battle\Events\UpdateRaidAttacksLeft;
use App\Game\Battle\Handlers\BattleEventHandler;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestPriority;
use App\Game\Core\Items\Services\ItemSocketRollService;
use App\Game\Core\Items\Values\ItemSocketEligibility;
use App\Game\Maps\Services\Common\UpdateRaidMonstersForLocation;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Messages\Events\ServerMessageEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RaidBossRewardHandler implements ShouldQueue
{
    use Dispatchable, HandleGivingAncestorItem, InteractsWithQueue, Queueable, SerializesModels, UpdateRaidMonstersForLocation;

    private int $characterId;

    private ?int $raidId;

    private int $monsterId;

    /**
     * @param int $characterId
     * @param int $monsterId
     * @param int|null $raidId
     */
    public function __construct(int $characterId, int $monsterId, ?int $raidId = null)
    {
        $this->characterId = $characterId;
        $this->raidId = $raidId;
        $this->monsterId = $monsterId;
    }

    /**
     * Queue the Raid Boss kill reward ahead of automated rewards, then hand out the Raid rewards and refresh the Raid monsters.
     *
     * @param BattleEventHandler $battleEventHandler
     * @param ItemSocketEligibility $itemSocketEligibility
     * @param ItemSocketRollService $itemSocketRollService
     * @return void
     *
     * @throws ModelNotFoundException
     */
    public function handle(BattleEventHandler $battleEventHandler, ItemSocketEligibility $itemSocketEligibility, ItemSocketRollService $itemSocketRollService): void
    {
        $character = Character::find($this->characterId);

        $battleEventHandler->processMonsterDeath($this->characterId, $this->monsterId, priority: BattleRewardRequestPriority::FIRST);

        if (is_null($this->raidId)) {
            return;
        }

        $raid = Raid::find($this->raidId);

        $killedRaidBoss = RaidBoss::where('raid_id', $raid->id)
            ->where('raid_boss_id', $this->monsterId)
            ->firstOrFail();

        $this->handleWhenRaidBossIsKilled($character, $killedRaidBoss->raidBoss, $itemSocketEligibility, $itemSocketRollService);

        $location = Location::where('x', $character->map->character_position_x)->where('y', $character->map->character_position_y)->first();

        $this->updateMonstersForRaid($character, $location);
    }

    /**
     * Announce the Raid Boss kill, give the killer the ancient reward, give the top damage dealers gear, and end all attacks on the boss.
     *
     * @param Character $character
     * @param Monster $raidBoss
     * @param ItemSocketEligibility $itemSocketEligibility
     * @param ItemSocketRollService $itemSocketRollService
     * @return void
     */
    private function handleWhenRaidBossIsKilled(Character $character, Monster $raidBoss, ItemSocketEligibility $itemSocketEligibility, ItemSocketRollService $itemSocketRollService): void
    {
        event(new GlobalMessageEvent($character->name.' Has slaughted: '.$raidBoss->name.' and has recieved a special Ancient gift from The Poet him self!'));

        $raid = Raid::find($this->raidId);
        $raidBossRecord = RaidBoss::where('raid_id', $raid->id)
            ->where('raid_boss_id', $raidBoss->id)
            ->firstOrFail();

        $this->giveAncientReward($character, $raid->artifact_item_id);

        $this->giveGearReward($raid, $raidBossRecord, $itemSocketEligibility, $itemSocketRollService);

        $this->zeroKilledBossParticipations($raid, $raidBossRecord);
    }

    /**
     * Set every participant's remaining attacks on the killed Raid Boss to zero and tell each of them.
     *
     * @param Raid $raid
     * @param RaidBoss $raidBoss
     * @return void
     */
    private function zeroKilledBossParticipations(Raid $raid, RaidBoss $raidBoss): void
    {
        RaidBossParticipation::where('raid_id', $raid->id)
            ->where('raid_boss_id', $raidBoss->id)
            ->chunkById(250, function ($participationRecords) use ($raidBoss) {
                foreach ($participationRecords as $record) {
                    $record->update([
                        'attacks_left' => 0,
                    ]);

                    $record = $record->refresh();

                    event(new UpdateRaidAttacksLeft(
                        $record->character->user_id,
                        0,
                        $record->damage_dealt,
                        $raidBoss->raid_boss_id,
                    ));
                }
            });
    }

    /**
     * Give the top participating Characters their random gear reward for the Raid Boss.
     *
     * @param Raid $raid
     * @param RaidBoss $raidBoss
     * @param ItemSocketEligibility $itemSocketEligibility
     * @param ItemSocketRollService $itemSocketRollService
     * @return void
     */
    private function giveGearReward(Raid $raid, RaidBoss $raidBoss, ItemSocketEligibility $itemSocketEligibility, ItemSocketRollService $itemSocketRollService): void
    {
        $raidParticipation = RaidBossParticipation::where('raid_id', $raid->id)
            ->where('raid_boss_id', $raidBoss->id)
            ->orderBy('damage_dealt', 'asc')
            ->take(10)
            ->get();

        foreach ($raidParticipation as $participator) {

            $item = Item::where('specialty_type', $raid->item_specialty_reward_type)->inRandomOrder()->first();

            if ($participator->character->isInventoryFull()) {
                event(new ServerMessageEvent($participator->character->user, 'Your inventory was full. You got no item. Make sure to clear room next time!'));

                return;
            }

            if (! is_null($item)) {
                $duplicatedItem = $item->duplicate();

                $duplicatedItem->sockets()->delete();

                $duplicatedItem->update([
                    'holy_stacks' => 20,
                    'socket_count' => 0,
                    'has_gems_socketed' => false,
                ]);

                $duplicatedItem = $duplicatedItem->refresh();

                if ($itemSocketEligibility->isEligible($duplicatedItem->type)) {

                    $duplicatedItem->update([
                        'socket_count' => $itemSocketRollService->rollForOrdinaryDrop($duplicatedItem),
                    ]);

                    $duplicatedItem = $duplicatedItem->refresh();
                }

                $slot = $participator->character->inventory->slots()->create([
                    'inventory_id' => $participator->character->inventory->id,
                    'item_id' => $duplicatedItem->id,
                ]);

                event(new ServerMessageEvent($participator->character->user, 'You were given: '.$slot->item->name, $slot->id));

                event(new GlobalMessageEvent('Congratulations to: '.$participator->character->name.' for doing: '.number_format($participator->damage_dealt).' total Damage to the raid boss! They have recieved a godly gift!'));
            }
        }
    }
}
