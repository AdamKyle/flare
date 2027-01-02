<?php

namespace App\Game\Skills\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GameMap;
use App\Flare\Models\Skill;
use App\Flare\Transformers\Serializer\PlainDataSerializer;
use App\Game\BattleRewardProcessing\Handlers\BattleMessageHandler;
use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilder;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Gems\Contracts\CharacterGemEffects;
use App\Game\Gems\Progression\Services\CharacterAreaGemEffectService;
use App\Game\Skills\Events\SkillLeveledUpServerMessageEvent;
use App\Game\Skills\Transformers\BasicSkillsTransformer;
use App\Game\Skills\Transformers\SkillsTransformer;
use League\Fractal\Manager;
use League\Fractal\Resource\Collection;
use League\Fractal\Resource\Item;

class SkillService
{
    use ResponseBuilder;

    private ?Skill $skillInTraining;

    /**
     * @param Manager $manager
     * @param BasicSkillsTransformer $basicSkillsTransformer
     * @param SkillsTransformer $skillsTransformer
     * @param BattleMessageHandler $battleMessageHandler
     * @param PlainDataSerializer $plainDataSerializer
     * @param RandomNumberGenerator $randomNumberGenerator
     * @param CharacterAreaGemEffectService $characterAreaGemEffectService
     * @param SkillBonusService $skillBonusService
     * @param CharacterGemEffects $characterGemEffects
     */
    public function __construct(
        private readonly Manager $manager,
        private readonly BasicSkillsTransformer $basicSkillsTransformer,
        private readonly SkillsTransformer $skillsTransformer,
        private readonly BattleMessageHandler $battleMessageHandler,
        private readonly PlainDataSerializer $plainDataSerializer,
        private readonly RandomNumberGenerator $randomNumberGenerator,
        private readonly CharacterAreaGemEffectService $characterAreaGemEffectService,
        private readonly SkillBonusService $skillBonusService,
        private readonly CharacterGemEffects $characterGemEffects,
    ) {}

    /**
     * Remember the Character's Skill that is currently training.
     *
     * @param Character $character
     * @return SkillService
     */
    public function setSkillInTraining(Character $character): SkillService
    {
        $this->skillInTraining = $character->skills->where('currently_training', true)->first();

        return $this;
    }

    /**
     * Return the Character's non-hidden Skills for the given game skill ids, transformed for display.
     *
     * @param Character $character
     * @param array $gameSkillIds
     * @return array
     */
    public function getSkills(Character $character, array $gameSkillIds): array
    {
        $skills = $character->skills()->whereIn('game_skill_id', $gameSkillIds)->where('is_hidden', false)->get();

        $skills = new Collection($skills, $this->basicSkillsTransformer);

        $this->manager->setSerializer($this->plainDataSerializer);

        return $this->manager->createData($skills)->toArray();
    }

    /**
     * Return one Skill transformed for its details view.
     *
     * @param Skill $skill
     * @return array
     */
    public function getSkill(Skill $skill): array
    {
        $skill = new Item($skill, $this->skillsTransformer);

        $this->manager->setSerializer($this->plainDataSerializer);

        return $this->manager->createData($skill)->toArray();
    }

    /**
     * Start training the chosen Skill, taking any other Skill out of training.
     *
     * @param Character $character
     * @param int $skillId
     * @param float $xpPercentage
     * @return array
     */
    public function trainSkill(Character $character, int $skillId, float $xpPercentage): array
    {
        $skill = $character->skills->filter(function ($skill) use ($skillId) {
            return $skill->id === $skillId && ! $skill->is_hidden;
        })->first();

        if (is_null($skill)) {
            return $this->errorResult('Invalid Input.');
        }

        if ($this->isAtMaxLevel($skill)) {
            $this->stopTrainingAtMaxLevel($skill);

            return $this->errorResult('This skill is already at max level.');
        }

        $skillCurrentlyTraining = $character->skills->filter(function ($skill) {
            return $skill->currently_training;
        })->first();

        if (! is_null($skillCurrentlyTraining)) {
            $skillCurrentlyTraining->update([
                'currently_training' => false,
                'xp_towards' => 0.0,
            ]);
        }

        $skill->update([
            'currently_training' => true,
            'xp_towards' => $xpPercentage,
            'xp_max' => is_null($skill->xp_max) ? $this->randomNumberGenerator->numberBetween(100, 150) : $skill->xp_max,
        ]);

        return $this->successResult([
            'message' => 'You are now training: '.$skill->name,
        ]);
    }

    /**
     * Give the training Skill the XP earned from a kill, after its training bonuses, and level it up.
     *
     * @param Character $character
     * @param int $xp
     * @return void
     */
    public function assignXPToTrainingSkill(Character $character, int $xp): void
    {
        if (is_null($this->skillInTraining)) {
            return;
        }

        if ($this->isAtMaxLevel($this->skillInTraining)) {
            $this->stopTrainingAtMaxLevel($this->skillInTraining);

            return;
        }

        $skillXp = $this->getXpForSkillIntraining($character, $xp);

        $newXp = $this->skillInTraining->xp + $skillXp;

        $this->skillInTraining->update(['xp' => $newXp]);
        $skillInTraining = $this->skillInTraining->refresh();

        $this->battleMessageHandler->handleSkillXpUpdate($character->user, $skillInTraining->name, $skillXp);

        $this->handlePossibleLevelUpForSkill($skillInTraining, $newXp);
    }

    /**
     * Give the training Skill an exact amount of XP and level it up.
     *
     * @param Character $character
     * @param int $totalXpToGive
     * @return void
     */
    public function giveXpToTrainingSkill(Character $character, int $totalXpToGive): void
    {
        if (is_null($this->skillInTraining)) {
            return;
        }

        if ($this->isAtMaxLevel($this->skillInTraining)) {
            $this->stopTrainingAtMaxLevel($this->skillInTraining);

            return;
        }

        $newXp = $this->skillInTraining->xp + $totalXpToGive;

        $this->skillInTraining->update(['xp' => $newXp]);
        $skillInTraining = $this->skillInTraining->refresh();

        $this->battleMessageHandler->handleSkillXpUpdate($character->user, $skillInTraining->name, $totalXpToGive);

        $this->handlePossibleLevelUpForSkill($skillInTraining, $newXp);
    }

    /**
     * Return the XP the Skill in training earns from the base XP after its training and map bonuses.
     *
     * @param Character $character
     * @param int $xp
     * @return int
     */
    public function getXpForSkillIntraining(Character $character, int $xp): int
    {
        if (is_null($this->skillInTraining)) {
            return 0;
        }

        if ($this->isAtMaxLevel($this->skillInTraining)) {
            $this->stopTrainingAtMaxLevel($this->skillInTraining);

            return 0;
        }

        $skillXp = $xp + ($xp * $this->skillInTraining->xp_towards);
        $skillXp = $skillXp + $skillXp * ($this->skillBonusService->skillTrainingBonus($this->skillInTraining) + $character->map->gameMap->skill_training_bonus);
        $skillXp += 5;

        $baseSkillClassId = $this->skillInTraining->baseSkill->game_class_id;

        if (! is_null($baseSkillClassId) && $baseSkillClassId === $character->game_class_id) {
            $skillXp = round($skillXp * (1 + $this->characterGemEffects->resolveForCharacterId($character->id)->classSkillXpGain()));
        }

        return $skillXp;
    }

    /**
     * Return the Character XP left after the training Skill takes its share.
     *
     * @param Character $character
     * @param int $xp
     * @return int
     */
    public function getCharacterXpWithSkillTrainingReduction(Character $character, int $xp): int
    {
        if (is_null($this->skillInTraining)) {
            return $xp;
        }

        if ($this->isAtMaxLevel($this->skillInTraining)) {
            $this->stopTrainingAtMaxLevel($this->skillInTraining);

            return $xp;
        }

        return $xp - ($xp * $this->skillInTraining->xp_towards);
    }

    /**
     * Assign a base 25 XP, raised by the Skill's training, map, and area gem bonuses, and return the XP actually kept.
     *
     * @param GameMap $gameMap
     * @param Skill $skill
     * @return int
     */
    public function assignXpToCraftingSkill(GameMap $gameMap, Skill $skill): int
    {
        $maxLevel = $skill->baseSkill->max_level;

        if ($skill->level >= $maxLevel) {
            $skill->update([
                'level' => $maxLevel,
                'xp' => 0,
            ]);

            return 0;
        }

        $craftingSkillBonus = $this->characterAreaGemEffectService->resolveForCharacter($skill->character)
            ->craftingSkillBonusFor($skill->game_skill_id);

        $xp = 25;
        $xp = $xp + $xp * ($this->skillBonusService->skillTrainingBonus($skill) + $gameMap->skill_training_bonus + $craftingSkillBonus);

        $newXp = $skill->xp + $xp;

        while ($newXp >= $skill->xp_max && ! $this->isAtMaxLevel($skill)) {
            $skill->update(['xp' => $skill->xp_max]);

            $newXp -= $skill->xp_max;

            $skill = $this->levelUpSkill($skill->refresh());
        }

        $discardedXp = $this->isAtMaxLevel($skill) ? $newXp : 0;

        $skill->update(['xp' => $newXp - $discardedXp]);

        return $xp - $discardedXp;
    }

    /**
     * Level up the training Skill for every full XP bar in the new XP total, queueing one attack data rebuild when it gained a level.
     *
     * @param Skill $skillInTraining
     * @param int $newXp
     * @return void
     */
    private function handlePossibleLevelUpForSkill(Skill $skillInTraining, int $newXp): void
    {
        $startingLevel = $skillInTraining->level;

        while ($newXp >= $skillInTraining->xp_max && ! $this->isAtMaxLevel($skillInTraining)) {
            $newXp -= $skillInTraining->xp_max;

            $skillInTraining = $this->levelUpTrainingSkill($skillInTraining, $newXp);
        }

        $this->queueAttackDataRebuildWhenLeveled($skillInTraining, $startingLevel);
    }

    /**
     * Raise the training Skill one level and keep the remaining XP, stopping training at its max level.
     *
     * @param Skill $skill
     * @param int $remainingXp
     * @return Skill
     */
    private function levelUpTrainingSkill(Skill $skill, int $remainingXp): Skill
    {
        $skill = $this->levelUpSkill($skill);

        if ($this->isAtMaxLevel($skill)) {
            $this->stopTrainingAtMaxLevel($skill);

            return $skill->refresh();
        }

        $skill->update(['xp' => $remainingXp]);

        return $skill->refresh();
    }

    /**
     * Queue one rebuild of the Character's attack data when the Skill gained a level.
     *
     * @param Skill $skill
     * @param int $startingLevel
     * @return void
     */
    private function queueAttackDataRebuildWhenLeveled(Skill $skill, int $startingLevel): void
    {
        if ($skill->level === $startingLevel) {
            return;
        }

        CharacterAttackTypesCacheBuilder::dispatch($skill->character);
    }

    /**
     * Raise the Skill one level, reset its XP and announce the new level.
     *
     * @param Skill $skill
     * @return Skill
     */
    private function levelUpSkill(Skill $skill): Skill
    {
        $level = min($skill->level + 1, $skill->baseSkill->max_level);

        $skill->update([
            'level' => $level,
            'xp_max' => $skill->can_train ? $level * 10 : $this->randomNumberGenerator->numberBetween(100, 350),
            'xp' => 0,
        ]);

        event(new SkillLeveledUpServerMessageEvent($skill->character->user, $skill->refresh()));

        return $skill->refresh();
    }

    /**
     * Determine whether the Skill has reached its max level.
     *
     * @param Skill $skill
     * @return bool
     */
    private function isAtMaxLevel(Skill $skill): bool
    {
        return $skill->level >= $skill->baseSkill->max_level;
    }

    /**
     * Hold the Skill at its max level and take it out of training.
     *
     * @param Skill $skill
     * @return void
     */
    private function stopTrainingAtMaxLevel(Skill $skill): void
    {
        $skill->update([
            'level' => $skill->baseSkill->max_level,
            'currently_training' => false,
            'xp' => 0,
            'xp_towards' => 0.0,
        ]);
    }
}
