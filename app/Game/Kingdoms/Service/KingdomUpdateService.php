<?php

namespace App\Game\Kingdoms\Service;

use App\Flare\Models\BuildingInQueue;
use App\Flare\Models\Character;
use App\Flare\Models\GameBuilding;
use App\Flare\Models\Kingdom;
use App\Flare\Models\KingdomBuilding;
use App\Flare\Models\KingdomLog;
use App\Flare\Models\Skill;
use App\Game\Kingdoms\Handlers\GiveKingdomsToNpcHandler;
use App\Game\Kingdoms\Handlers\TooMuchPopulationHandler;
use App\Game\Kingdoms\Handlers\Traits\DestroyKingdom;
use App\Game\Kingdoms\Traits\CalculateMorale;
use App\Game\Kingdoms\Values\KingdomLogStatus;
use App\Game\Kingdoms\Values\KingdomMaxValue;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Messages\Events\ServerMessageEvent;
use App\Game\Skills\Contracts\SkillBonusQuery;
use App\Game\Skills\Values\SkillTypeValue;
use Facades\App\Flare\Services\UserOnlineService;

class KingdomUpdateService
{
    use CalculateMorale, DestroyKingdom;

    private ?Kingdom $kingdom;

    private ?Character $character;

    /**
     * @param GiveKingdomsToNpcHandler $giveKingdomsToNpcHandler
     * @param TooMuchPopulationHandler $tooMuchPopulationHandler
     * @param UpdateKingdom $updateKingdom
     * @param SkillBonusQuery $skillBonusQuery
     */
    public function __construct(
        private readonly GiveKingdomsToNpcHandler $giveKingdomsToNpcHandler,
        private readonly TooMuchPopulationHandler $tooMuchPopulationHandler,
        private readonly UpdateKingdom $updateKingdom,
        private readonly SkillBonusQuery $skillBonusQuery,
    ) {}

    /**
     * Set the kingdom to update and its owning Character, or no Character when the NPC owns it.
     *
     * @param Kingdom $kingdom
     * @return KingdomUpdateService
     */
    public function setKingdom(Kingdom $kingdom): KingdomUpdateService
    {
        $this->kingdom = $kingdom;

        if (! $this->kingdom->npc_owned) {
            $this->character = $this->kingdom->character;
        }

        if ($this->kingdom->npc_owned) {
            $this->character = null;
        }

        return $this;
    }

    /**
     * Return the updated kingdom, or null when it was handed to the NPC or destroyed.
     *
     * @return ?Kingdom
     */
    public function getKingdom(): ?Kingdom
    {
        if (is_null($this->kingdom)) {
            return null;
        }

        return $this->kingdom;
    }

    /**
     * Run the hourly kingdom update: NPC hand-over or destruction, over-population, healing, morale, treasury, resources, population and protection.
     *
     * @return void
     */
    public function updateKingdom(): void
    {

        if (is_null($this->character)) {
            $lastWalked = $this->getLastTimeWalked();

            if ($lastWalked >= 30) {
                $this->destroyNPCKingdom();
            }

            $this->kingdom = null;

            return;
        }

        $character = $this->kingdom->character;

        $additionalLogData = [
            'kingdom_data' => [
                'x' => $this->kingdom->x_position,
                'y' => $this->kingdom->y_position,
                'name' => $this->kingdom->name,
                'game_map_name' => $this->kingdom->gameMap->name,
            ],
        ];

        if ($this->shouldGiveKingdomToNpc()) {
            $this->giveKingdomsToNpcHandler->giveKingdomToNPC($this->kingdom);

            event(new ServerMessageEvent($this->character->user, 'Your kingdom has been given over to the NPC: The Old Man. Kingdom has not been walked in 90 days or more.'));

            $gameMapName = $this->kingdom->gameMap->name;
            $xPosition = $this->kingdom->x_position;
            $yPosition = $this->kingdom->y_position;

            $this->kingdom = null;

            $additionalLogData['kingdom_data']['reason'] = 'Your kingdom was handed over to The Old Man and made a NPC kingdom because you did not walk it with in 90 days.';

            $this->createKingdomLog($character, $additionalLogData, KingdomLogStatus::NOT_WALKED->value);

            event(new GlobalMessageEvent('A kingdom on: '.$gameMapName.' at (X/Y): '.$xPosition.'/'.$yPosition.' has been neglected. The Old Man has taken it (New NPC Kingdom up for grabs).'));

            return;
        }

        if ($this->isTheOldManAngry()) {

            $this->tooMuchPopulationHandler->setKingdom($this->kingdom)->handleAngryNPC();

            $kingdom = $this->tooMuchPopulationHandler->getKingdom();

            if (is_null($kingdom)) {

                $additionalLogData['kingdom_data']['reason'] = 'Your kingdom was over populated and you could not afford the 10,000 Gold per additional person over your max population.';

                $this->createKingdomLog($character, $additionalLogData, KingdomLogStatus::OVER_POPULATED->value);

                return;
            }

            $this->kingdom = $kingdom;
        }

        $this->healBuildingsByPercentage();

        $this->updateKingdomMorale();

        $this->updateKingdomTreasury();

        $this->updateKingdomResources();

        $this->updateKingdomPopulation();

        $this->alertUsersOfKingdomRemoval();

        $this->updateKingdomProtectedUntil();
    }

    /**
     * Record a kingdom log entry for the Character with the given status and details.
     *
     * @param Character $character
     * @param array $additionalData
     * @param int $status
     * @return void
     */
    private function createKingdomLog(Character $character, array $additionalData, int $status): void
    {
        $log = [
            'to_kingdom_id' => null,
            'from_kingdom_id' => null,
            'status' => $status,
            'published' => true,
            'additional_details' => $additionalData,
            'character_id' => $character->id,
            'old_buildings' => [],
            'new_buildings' => [],
            'old_units' => [],
            'new_units' => [],
            'morale_loss' => 1.0,
        ];

        KingdomLog::create($log);

        $this->updateKingdom->updateKingdomLogs($character);
    }

    /**
     * Update the protection status.
     *
     * @return void
     */
    private function updateKingdomProtectedUntil()
    {
        if (is_null($this->kingdom->protected_until)) {
            return;
        }

        $protectionIsOver = now()->gte($this->kingdom->protected_until);

        if ($protectionIsOver) {
            $this->kingdom->update([
                'protected_until' => null,
            ]);

            $this->alertUserToLossOfProtection();
        }

        $this->kingdom = $this->kingdom->refresh();
    }

    /**
     * Destroy the NPC owned kingdom being updated.
     *
     * @return void
     */
    private function destroyNPCKingdom(): void
    {
        $this->destroyKingdom($this->kingdom);

        $this->kingdom = null;
    }

    /**
     * Check whether the kingdom's current population is above its max population.
     *
     * @return bool
     */
    private function isTheOldManAngry(): bool
    {

        $currentPopulation = $this->kingdom->current_population;
        $maxPopulation = $this->kingdom->max_population;

        return $currentPopulation > $maxPopulation;
    }

    /**
     * Check whether a player-owned kingdom has never been walked or was last walked 90 or more days ago.
     *
     * @return bool
     */
    private function shouldGiveKingdomToNpc(): bool
    {
        if (! $this->kingdom->npc_owned && is_null($this->kingdom->last_walked)) {
            return true;
        }

        if (! $this->kingdom->npc_owned && ! is_null($this->kingdom->last_walked)) {
            $lastTimeWalked = $this->getLastTimeWalked();

            if ($lastTimeWalked >= 90) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the number of days since the kingdom was last walked.
     *
     * @return int
     */
    private function getLastTimeWalked(): int
    {
        return $this->kingdom->last_walked->diffInDays(now());
    }

    /**
     * Heal each damaged building that is not in the building queue by 5% of its current durability.
     *
     * @return void
     */
    private function healBuildingsByPercentage(): void
    {
        $buildings = $this->kingdom->buildings;

        foreach ($buildings as $building) {
            $isInQueue = BuildingInQueue::where('building_id', $building->id)
                ->where('kingdom_id', $this->kingdom->id)
                ->first();

            $currentDur = $building->current_durability;
            $maxDur = $building->max_durability;

            if ($currentDur < $maxDur && is_null($isInQueue)) {
                $currentDur = $currentDur + ($currentDur * 0.05);

                $building->update([
                    'current_durability' => ($currentDur > $maxDur) ? $maxDur : $currentDur,
                ]);
            }
        }

        $this->kingdom = $this->kingdom->refresh();
    }

    /**
     * Adjust the kingdom morale from its building durability, minus 10% when it has not been walked for 30 or more days.
     *
     * @return void
     */
    private function updateKingdomMorale(): void
    {
        $lastWalked = $this->getLastTimeWalked();
        $character = $this->kingdom->character;

        $morale = $this->reduceOrIncreaseMoraleForBuildings();

        if ($lastWalked >= 30) {
            $morale -= 0.10;

            event(new ServerMessageEvent(
                $character->user,
                $this->kingdom->name.
                ' is losing morale, due to not being walked for more than 30 days, at Location (x/y): '.
                $this->kingdom->x_position.'/'.$this->kingdom->y_position.' on the: '.
                $this->kingdom->gameMap->name.' plane.'
            ));
        }

        $this->kingdom->update([
            'current_morale' => $morale > $this->kingdom->max_morale ? $this->kingdom->max_morale : ($morale < 0 ? 0 : $morale),
        ]);

        $this->kingdom->refresh();
    }

    /**
     * Grow the kingdom's treasury by its owner's kingdom Skill bonus plus a keep level bonus while morale holds.
     *
     * @return void
     */
    private function updateKingdomTreasury(): void
    {
        if (KingdomMaxValue::isTreasuryAtMax($this->kingdom)) {
            return;
        }

        if ($this->kingdom->current_morale < 0.50) {
            return;
        }

        $skill = $this->getCharacterSkillThatEffectsKingdoms($this->kingdom->character);
        $keep = $this->getTheKeepBuilding();
        $currentTreasury = $this->kingdom->treasury;

        $total = max(1, ceil($currentTreasury + $currentTreasury * ($this->skillBonusQuery->skillBonus($skill) + ($keep->level / 100))));

        $this->kingdom->update([
            'treasury' => min($total, KingdomMaxValue::MAX_TREASURY),
        ]);

        $this->kingdom = $this->kingdom->refresh();
    }

    /**
     * Increase wood, clay, stone and iron from each resource building that exists and is not destroyed.
     *
     * @return void
     */
    private function updateKingdomResources(): void
    {
        $resources = ['wood', 'clay', 'stone', 'iron'];

        foreach ($resources as $resource) {
            $building = $this->kingdom->buildings->where('gives_resources', true)->where('increase_in_'.$resource)->first();

            if (is_null($building) || $building->current_durability === 0) {
                continue;
            }

            $this->increaseResource($building, $resource);
        }

        $this->kingdom = $this->kingdom->refresh();
    }

    /**
     * Grow the kingdom population from the farm, scaled by the farm's durability and capped at the max population.
     *
     * @return void
     */
    private function updateKingdomPopulation(): void
    {
        $building = $this->kingdom->buildings->where('is_farm', true)->first();
        $increaseAmount = $building->population_increase;
        $currentPop = $this->kingdom->current_population;
        $maxPop = $this->kingdom->max_population;
        $currentDur = $building->current_durability;
        $maxDur = $building->max_durability;

        if ($building->current_durability === 0) {
            return;
        }

        $percentage = $currentDur / $maxDur;

        if ($percentage < 1) {
            $newAmount = $currentPop + ($increaseAmount * $percentage);
        }

        if ($percentage >= 1) {
            $newAmount = $currentPop + $increaseAmount;
        }

        $this->kingdom->update([
            'current_population' => $newAmount > $maxPop ? $maxPop : $newAmount,
        ]);

        $this->kingdom = $this->kingdom->refresh();
    }

    /**
     * Calculate the kingdom morale after building durability effects.
     *
     * @return float
     */
    private function reduceOrIncreaseMoraleForBuildings(): float
    {
        return $this->calculateNewMorale($this->kingdom, $this->kingdom->current_morale);
    }

    /**
     * Increase one kingdom resource by the building's output, scaled by the building's durability and capped at the resource max.
     *
     * @param KingdomBuilding $building
     * @param string $resource
     * @return void
     */
    private function increaseResource(KingdomBuilding $building, string $resource): void
    {
        $currentDurability = $building->current_durability;
        $maxDurability = $building->max_durability;
        $percentage = $currentDurability / $maxDurability;

        $increaseAmount = $building->{'increase_in_'.$resource};
        $currentAmount = $this->kingdom->{'current_'.$resource};
        $maxAmount = $this->kingdom->{'max_'.$resource};

        if ($percentage < 1) {
            $currentAmount += ($increaseAmount + $increaseAmount * $percentage);
        }

        if ($percentage === 1) {
            $currentAmount += $increaseAmount;
        }

        $this->kingdom->{'current_'.$resource} = min($currentAmount, $maxAmount);
        $this->kingdom->save();

        $this->kingdom = $this->kingdom->refresh();
    }

    /**
     * Return the Character's Skill that affects kingdoms.
     *
     * @param Character $character
     * @return Skill
     */
    private function getCharacterSkillThatEffectsKingdoms(Character $character): Skill
    {
        return $character->skills->filter(function ($skill) {
            return $skill->baseSkill->type === SkillTypeValue::EFFECTS_KINGDOM->value;
        })->first();
    }

    /**
     * Return the kingdom's Keep building.
     *
     * @return KingdomBuilding
     */
    private function getTheKeepBuilding(): KingdomBuilding
    {
        return $this->kingdom->buildings()
            ->where('game_building_id', GameBuilding::where('name', 'Keep')->first()->id)
            ->first();
    }

    /**
     * Tell the online owner the kingdom was updated when they allow update messages, then push the updated kingdom to them.
     *
     * @return void
     */
    private function alertUsersOfKingdomRemoval(): void
    {
        $user = $this->kingdom->character->user;

        if (UserOnlineService::isOnline($user) && $user->show_kingdom_update_messages) {
            $x = $this->kingdom->x_position;
            $y = $this->kingdom->y_position;
            $gameMap = $this->kingdom->gameMap;

            event(new ServerMessageEvent(
                $user,
                $this->kingdom->name.' Was updated per the hourly update at (X/Y): '.$x.'/'.$y.
                ' On plane: '.$gameMap->name
            ));
        }

        $this->updateKingdom->updateKingdom($this->kingdom);
    }

    /**
     * Tell the online owner that their kingdom has lost its protection.
     *
     * @return void
     */
    private function alertUserToLossOfProtection(): void
    {
        $user = $this->kingdom->character->user;

        if (UserOnlineService::isOnline($user) && $user->show_kingdom_update_messages) {
            $x = $this->kingdom->x_position;
            $y = $this->kingdom->y_position;
            $gameMap = $this->kingdom->gameMap;

            event(new ServerMessageEvent(
                $user,
                $this->kingdom->name.' lost its protection and is open to everyone now at (X/Y): '.$x.'/'.$y.
                ' On plane: '.$gameMap->name
            ));
        }

        $this->updateKingdom->updateKingdom($this->kingdom);
    }
}
