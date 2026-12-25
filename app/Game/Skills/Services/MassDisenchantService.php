<?php

namespace App\Game\Skills\Services;

use App\Flare\Models\Character;
use App\Flare\Models\InventorySlot;
use App\Flare\Models\Skill;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Core\Chance\ChanceCalculator;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use App\Game\Core\Items\Values\ItemEffectType;
use Illuminate\Support\Collection;

class MassDisenchantService
{
    private int $goldDust = 0;

    private int $goldDustRushGain = 0;

    private int $skillXP = 0;

    private int $disenchantingLeveledTimes = 0;

    private int $enchantingLevelTimes = 0;

    private float|int $baseSkillXP = 0;

    private Character $character;

    private Skill $disenchantingSkill;

    private Skill $enchantingSkill;

    private ?InventorySlot $questSlot = null;

    /**
     * @param SkillCheckService $skillCheckService
     * @param RandomNumberGenerator $randomNumberGenerator
     * @param ChanceCalculator $chanceCalculator
     * @param SkillBonusService $skillBonusService
     */
    public function __construct(
        private readonly SkillCheckService $skillCheckService,
        private readonly RandomNumberGenerator $randomNumberGenerator,
        private readonly ChanceCalculator $chanceCalculator,
        private readonly SkillBonusService $skillBonusService,
    ) {}

    /**
     * Prepare the Character's disenchanting and enchanting Skills, gold dust rush slot, and base Skill XP.
     *
     * @param Character $character
     * @return MassDisenchantService
     */
    public function setUp(Character $character): MassDisenchantService
    {
        $this->character = $character;

        $this->disenchantingSkill = $character->skills->filter(function ($skill) {
            return $skill->type()->isDisenchanting();
        })->first();

        $this->enchantingSkill = $character->skills->filter(function ($skill) {
            return $skill->type()->isEnchanting();
        })->first();

        $this->questSlot = $character->inventory->slots->filter(function ($slot) {
            return $slot->item->type === 'quest' && $slot->item->effect === ItemEffectType::GOLD_DUST_RUSH->value;
        })->first();

        $this->baseSkillXP = 25 + 25 * $this->skillBonusService->skillTrainingBonus($this->disenchantingSkill);

        return $this;
    }

    /**
     * Return how many times the disenchanting Skill leveled during this run.
     *
     * @return int
     */
    public function getDisenchantingTimesLeveled(): int
    {
        return $this->disenchantingLeveledTimes;
    }

    /**
     * Return how many times the enchanting Skill leveled during this run.
     *
     * @return int
     */
    public function getEnchantingTimesLeveled(): int
    {
        return $this->enchantingLevelTimes;
    }

    /**
     * Return the gold dust gained during this run.
     *
     * @return int
     */
    public function getTotalGoldDust(): int
    {
        return $this->goldDust;
    }

    /**
     * Disenchant every slot, then pay out the gold dust and Skill XP the run earned.
     *
     * @param Collection $slots
     * @return void
     */
    public function disenchantItems(Collection $slots): void
    {
        foreach ($slots as $slot) {
            $this->disenchantItem($slot);
        }

        if ($this->goldDustRushGain > 0 && ! is_null($this->questSlot) && $this->fetchDCRoll() === 100) {
            $this->goldDust += (int) floor($this->goldDustRushGain * 0.05);
        }

        $newGoldDust = $this->character->gold_dust + $this->goldDust;

        if ($newGoldDust > CurrencyLimit::MAX_GOLD_DUST) {
            $newGoldDust = CurrencyLimit::MAX_GOLD_DUST;
        }

        $character = $this->character;
        $this->skillXP += $this->disenchantingSkill->xp;

        $this->disenchantingSkill = $this->giveXpToSkill($this->disenchantingSkill, $this->skillXP, 'disenchantingLeveledTimes');

        $this->enchantingSkill = $this->giveXpToSkill($this->enchantingSkill, $this->skillXP / 2, 'enchantingLevelTimes');

        $character->update([
            'gold_dust' => $newGoldDust,
        ]);

        $character = $character->refresh();

        event(new UpdateCharacterBaseDetailsEvent($character));

        event(new UpdateCharacterInventoryCountEvent($character));
    }

    /**
     * Give the Skill its XP, leveling it as many times as the XP allows.
     *
     * @param Skill $skill
     * @param int $leftOver
     * @param string $leveledType
     * @return Skill
     */
    private function giveXpToSkill(Skill $skill, int $leftOver, string $leveledType): Skill
    {
        if ($skill->level >= $skill->baseSkill->max_level) {
            return $this->normalizeMaxLevelSkill($skill, $leveledType);
        }

        while ($leftOver >= $skill->xp_max && $skill->level < $skill->baseSkill->max_level) {
            $leftOver -= $skill->xp_max;
            $this->levelUpSkill($skill, $leveledType);

            $skill = $skill->refresh();
        }

        if ($skill->level >= $skill->baseSkill->max_level) {
            return $this->normalizeMaxLevelSkill($skill, $leveledType);
        }

        $skill->update([
            'xp' => $leftOver,
        ]);

        return $this->refreshSkillForLeveledType($skill, $leveledType);
    }

    /**
     * Raise the Skill one level, resetting its XP, and count the level up for the leveled Skill type.
     *
     * @param Skill $skill
     * @param string $leveledType
     * @return void
     */
    private function levelUpSkill(Skill $skill, string $leveledType): void
    {
        $level = min($skill->level + 1, $skill->baseSkill->max_level);

        $skill->update([
            'level' => $level,
            'xp_max' => $skill->can_train ? $level * 10 : $this->randomNumberGenerator->numberBetween(100, 350),
            'xp' => 0,
        ]);

        $this->{$leveledType} += 1;
    }

    /**
     * Disenchant one slot, adding its gold dust and Skill XP to the run.
     *
     * @param InventorySlot $slot
     * @return void
     */
    private function disenchantItem(InventorySlot $slot): void
    {
        $dcCheck = $this->skillCheckService->getDCCheck($this->disenchantingSkill);
        $roll = $this->skillCheckService->characterRoll($this->disenchantingSkill);

        if ($roll > $dcCheck) {
            $this->addSuccessfulDisenchantGoldDust();

            $this->skillXP += $this->getSkillXp();

            $slot->delete();

            return;
        }

        if ($this->goldDust < CurrencyLimit::MAX_GOLD_DUST) {
            $this->goldDust += $this->updateGoldDust(true);
        }

        $slot->delete();
    }

    /**
     * Add a successful disenchant's gold dust to the run and to the gold dust rush pool.
     *
     * @return void
     */
    private function addSuccessfulDisenchantGoldDust(): void
    {
        if ($this->goldDust >= CurrencyLimit::MAX_GOLD_DUST) {
            return;
        }

        $goldDust = $this->updateGoldDust();

        $this->goldDust += $goldDust;
        $this->goldDustRushGain += $goldDust;
    }

    /**
     * Return the Skill XP one successful disenchant earns on the Character's map.
     *
     * @return float|int
     */
    private function getSkillXp(): float|int
    {
        $gameMap = $this->character->map->gameMap;

        $skillXP = $this->baseSkillXP;

        if (! is_null($gameMap->skill_training_bonus)) {
            $skillXP = $skillXP + $skillXP * $gameMap->skill_training_bonus;
        }

        return $skillXP;
    }

    /**
     * Return the gold dust one disenchant earns, with the disenchanting Skill bonus on a success.
     *
     * @param bool $failedCheck
     * @return int
     */
    private function updateGoldDust(bool $failedCheck = false): int
    {
        $goldDust = ! $failedCheck ? $this->fetchGoldDustAmount() : 1;

        if (! $failedCheck) {
            $goldDust = (int) ($goldDust + $goldDust * $this->disenchantingSkill->bonus);
        }

        return $goldDust;
    }

    /**
     * Roll the base gold dust for a successful disenchant, kept protected as the random-number test seam.
     *
     * @return int
     */
    protected function fetchGoldDustAmount(): int
    {
        return $this->randomNumberGenerator->numberBetween(2, 1150);
    }

    /**
     * Roll for the gold dust rush, returning 100 on a hit, kept protected as the random-number test seam.
     *
     * @return int
     */
    protected function fetchDCRoll(): int
    {
        return $this->chanceCalculator->passesOneIn(100) ? 100 : 99;
    }

    /**
     * Pin the Skill at its max level with no XP.
     *
     * @param Skill $skill
     * @param string $leveledType
     * @return Skill
     */
    private function normalizeMaxLevelSkill(Skill $skill, string $leveledType): Skill
    {
        $skill->update([
            'level' => $skill->baseSkill->max_level,
            'xp' => 0,
        ]);

        return $this->refreshSkillForLeveledType($skill, $leveledType);
    }

    /**
     * Reload the Skill and store it as the run's disenchanting or enchanting Skill.
     *
     * @param Skill $skill
     * @param string $leveledType
     * @return Skill
     */
    private function refreshSkillForLeveledType(Skill $skill, string $leveledType): Skill
    {
        $skill = $skill->refresh();

        if ($leveledType === 'enchantingLevelTimes') {
            $this->enchantingSkill = $skill;

            return $skill;
        }

        $this->disenchantingSkill = $skill;

        return $skill;
    }
}
