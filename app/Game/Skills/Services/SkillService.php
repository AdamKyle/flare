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
     * Set the current skill in training
     *
     * @param Character $character The character whose training skill is being resolved.
     */
    public function setSkillInTraining(Character $character): SkillService
    {
        $this->skillInTraining = $character->skills->where('currently_training', true)->first();

        return $this;
    }

    /**
     * Gets the skills for a player.
     *
     * @param Character $character The character whose skills are being fetched.
     * @param array $gameSkillIds The game skill ids to filter by.
     * @return array The transformed, non-hidden matching skills.
     */
    public function getSkills(Character $character, array $gameSkillIds): array
    {
        $skills = $character->skills()->whereIn('game_skill_id', $gameSkillIds)->where('is_hidden', false)->get();

        $skills = new Collection($skills, $this->basicSkillsTransformer);

        $this->manager->setSerializer($this->plainDataSerializer);

        return $this->manager->createData($skills)->toArray();
    }

    /**
     * Fetch Skill Info.
     *
     * @param Skill $skill The skill to fetch info for.
     * @return array The transformed skill payload.
     */
    public function getSkill(Skill $skill): array
    {
        $skill = new Item($skill, $this->skillsTransformer);

        $this->manager->setSerializer($this->plainDataSerializer);

        return $this->manager->createData($skill)->toArray();
    }

    /**
     * Sets a skill to training.
     *
     * If a skill is in training, remove it from training.
     *
     * @param Character $character The character setting a skill to train.
     * @param int $skillId The id of the skill to train.
     * @param float $xpPercentage The XP percentage to direct towards training.
     * @return array The train-skill result.
     */
    public function trainSkill(Character $character, int $skillId, float $xpPercentage): array
    {
        // Find the skill we want to train.
        $skill = $character->skills->filter(function ($skill) use ($skillId) {
            return $skill->id === $skillId && ! $skill->is_hidden;
        })->first();

        if (is_null($skill)) {
            return $this->errorResult('Invalid Input.');
        }

        if ($skill->level >= $skill->baseSkill->max_level) {
            $skill->update([
                'level' => $skill->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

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

        // Begin training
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
     * Assign XP to a training skill.
     *
     * @param Character $character The character whose training skill is being assigned XP.
     * @param int $xp The base XP amount before training-specific adjustments.
     * @return void This method does not return a value.
     */
    public function assignXPToTrainingSkill(Character $character, int $xp): void
    {
        if (is_null($this->skillInTraining)) {
            return;
        }

        if ($this->skillInTraining->level >= $this->skillInTraining->baseSkill->max_level) {
            $this->skillInTraining->update([
                'level' => $this->skillInTraining->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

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
     * Give a specific amount of xp to a skill in training
     *
     * @param Character $character The character whose training skill receives the XP.
     * @param int $totalXpToGive The exact XP amount to give.
     */
    public function giveXpToTrainingSkill(Character $character, int $totalXpToGive): void
    {
        if (is_null($this->skillInTraining)) {
            return;
        }

        if ($this->skillInTraining->level >= $this->skillInTraining->baseSkill->max_level) {
            $this->skillInTraining->update([
                'level' => $this->skillInTraining->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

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

        if ($this->skillInTraining->level >= $this->skillInTraining->baseSkill->max_level) {
            $this->skillInTraining->update([
                'level' => $this->skillInTraining->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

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
     * Get the XP after being reduced from any skill in training.
     *
     * @param Character $character The character whose training skill reduction applies.
     * @param int $xp The XP amount before the training reduction.
     * @return int The XP amount after the training reduction.
     */
    public function getCharacterXpWithSkillTrainingReduction(Character $character, int $xp): int
    {
        if (is_null($this->skillInTraining)) {
            return $xp;
        }

        if ($this->skillInTraining->level >= $this->skillInTraining->baseSkill->max_level) {
            $this->skillInTraining->update([
                'level' => $this->skillInTraining->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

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
        $discardedXp = 0;

        while ($newXp >= $skill->xp_max) {
            $skill->update(['xp' => $skill->xp_max]);

            $newXp -= $skill->xp_max;
            $skill = $skill->refresh();

            $skill = $this->levelUpSkill($skill);

            if ($skill->level >= $maxLevel) {
                $discardedXp = $newXp;
                $newXp = 0;
                break;
            }
        }

        $skill->update(['xp' => $newXp]);

        return $xp - $discardedXp;
    }

    /**
     * Handle possibly leveling up the skill.
     *
     * @param Skill $skillInTraining The skill currently in training.
     * @param int $newXp The skill's new XP total before resolving any level ups.
     * @return void This method does not return a value.
     */
    private function handlePossibleLevelUpForSkill(Skill $skillInTraining, int $newXp): void
    {
        if ($skillInTraining->level >= $skillInTraining->baseSkill->max_level) {
            $skillInTraining->update([
                'level' => $skillInTraining->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

            return;
        }

        $startingLevel = $skillInTraining->level;

        while ($newXp >= $skillInTraining->xp_max) {
            $newXp -= $skillInTraining->xp_max;

            $skillInTraining = $this->levelUpSkill($skillInTraining);

            if ($skillInTraining->level >= $skillInTraining->baseSkill->max_level) {
                $newXp = 0;

                $skillInTraining->update([
                    'level' => $skillInTraining->baseSkill->max_level,
                    'currently_training' => false,
                    'xp' => $newXp,
                    'xp_towards' => 0.0,
                ]);

                $skillInTraining = $skillInTraining->refresh();

                break;
            }

            $skillInTraining->update(['xp' => $newXp]);

            $skillInTraining = $skillInTraining->refresh();
        }

        if ($newXp > 0) {
            $skillInTraining->update(['xp' => $newXp]);
        }

        $this->queueAttackDataRebuildWhenLeveled($skillInTraining, $startingLevel);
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
     * Raise the Skill one level when its XP has filled, stopping training once it reaches its max level.
     *
     * @param Skill $skill
     * @return Skill
     */
    private function levelUpSkill(Skill $skill): Skill
    {
        if ($skill->level >= $skill->baseSkill->max_level) {
            $skill->update([
                'level' => $skill->baseSkill->max_level,
                'currently_training' => false,
                'xp' => 0,
                'xp_towards' => 0.0,
            ]);

            return $skill->refresh();
        }

        if ($skill->xp < $skill->xp_max) {
            return $skill->refresh();
        }

        $level = min($skill->level + 1, $skill->baseSkill->max_level);

        $skill->update([
            'level' => $level,
            'xp_max' => $skill->can_train ? $level * 10 : $this->randomNumberGenerator->numberBetween(100, 350),
            'xp' => 0,
        ]);

        event(new SkillLeveledUpServerMessageEvent($skill->character->user, $skill->refresh()));

        return $skill->refresh();
    }
}
