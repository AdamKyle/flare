<?php

namespace App\Game\Battle\Services;

use App\Flare\Models\Character;
use App\Flare\Models\Npc;
use App\Game\Battle\Events\AttackTimeOutEvent;
use App\Game\Battle\Handlers\BattleEventHandler;
use App\Game\BattleRewardProcessing\Enums\BattleRewardRequestPriority;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Factions\FactionLoyalty\Services\FactionLoyaltyService;

class FactionLoyaltyFightService
{
    use ResponseBuilder;

    /**
     * @param MonsterFightService $monsterFightService
     * @param BattleEventHandler $battleEventHandler
     * @param FactionLoyaltyService $factionLoyaltyService
     */
    public function __construct(private readonly MonsterFightService $monsterFightService, private readonly BattleEventHandler $battleEventHandler, private readonly FactionLoyaltyService $factionLoyaltyService) {}

    /**
     * Fight the faction loyalty bounty Monster, which only counts when the Character kills it in one hit.
     *
     * @param Character $character
     * @param int $monsterId
     * @param int $npcId
     * @param string $attackType
     * @return array
     */
    public function fightMonster(Character $character, int $monsterId, int $npcId, string $attackType): array
    {

        $npc = Npc::find($npcId);

        $params = [
            'selected_monster_id' => $monsterId,
            'attack_type' => $attackType,
        ];

        event(new AttackTimeOutEvent($character));

        $data = $this->monsterFightService->setupMonster($character, $params, true);

        $result = $this->handleDiedToTheMonster($character, $npc, $data);

        if (! empty($result)) {
            return $result;
        }

        $data = $this->monsterFightService->fightMonster($character, $attackType, true, true);

        $result = $this->handleDiedToTheMonster($character, $npc, $data);

        if (! empty($result)) {
            return $result;
        }

        $result = $this->handleMonsterDeath($character, $npc, $data);

        if (! empty($result)) {
            return $result;
        }

        return $this->successResult([
            'message' => $npc->real_name.' is annoyed you cannot kill the requested creature in one hit. "Child I grow bored of these games." (You might be to weak or your equipment is not good enough. Have you invested in Class Skills?) Try fighting it manually to understand why you didnt kill it one hit. (You can also manually fight the creature until its dead to gain the point.)',
            'must_revive' => false,
        ]);
    }

    /**
     * Mark the Character dead and return the must-revive result when the Monster killed them, or an empty array otherwise.
     *
     * @param Character $character
     * @param Npc $npc
     * @param array $data
     * @return array
     */
    private function handleDiedToTheMonster(Character $character, Npc $npc, array $data): array
    {
        if ($data['health']['current_character_health'] <= 0) {
            $this->battleEventHandler->processDeadCharacter($character);

            return $this->successResult([
                'message' => 'You have fallen in battle. You must revive! Aside from that, '.$npc->real_name.' is ashamed to know you. (Go and level your character up through exploration or manual fighting or change your gear up. These fights reset, so you will just keep dying. Try fighting it manually to understand why.)',
                'must_revive' => true,
            ]);
        }

        return [];
    }

    /**
     * Queue the kill reward ahead of automated rewards and return the success result when the Monster died, or an empty array otherwise.
     *
     * @param Character $character
     * @param Npc $npc
     * @param array $data
     * @return array
     */
    private function handleMonsterDeath(Character $character, Npc $npc, array $data): array
    {
        if ($data['health']['current_monster_health'] <= 0) {
            $this->battleEventHandler->processMonsterDeath($character->id, $data['monster']['id'], priority: BattleRewardRequestPriority::FIRST);

            return $this->successResult([
                'message' => 'You have slaughtered the monster! '.$npc->real_name.' is happy with your progress! (Check Server Messages for more details on items and additional messages. On mobile, you can select Server Messages from the Orange Chat Tabs drop down below)',
                'must_revive' => false,
            ]);
        }

        return [];
    }
}
