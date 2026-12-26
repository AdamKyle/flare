<?php

namespace App\Console\DevelopmentCommands;

use App\Flare\Models\Character;
use App\Flare\Models\Skill;
use App\Game\Character\Builders\AttackBuilders\Handler\UpdateCharacterAttackTypesHandler;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Skills\Services\UpdateCharacterSkillsService;
use Illuminate\Console\Command;

class SetCharacterSkill extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'set:character-skill {name} {skill} {level} {xpShort}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set a local @test.com character\'s trainable or crafting skill to a level, a set amount of XP short of the next level';

    /**
     * @param UpdateCharacterAttackTypesHandler $updateCharacterAttackTypesHandler
     * @param UpdateCharacterSkillsService $updateCharacterSkillsService
     * @param RandomNumberGenerator $randomNumberGenerator
     */
    public function __construct(
        private readonly UpdateCharacterAttackTypesHandler $updateCharacterAttackTypesHandler,
        private readonly UpdateCharacterSkillsService $updateCharacterSkillsService,
        private readonly RandomNumberGenerator $randomNumberGenerator,
    ) {
        parent::__construct();
    }

    /**
     * Set the named test character's skill to the level and XP short, refresh its attack data and skills, and print each column before and after.
     *
     * @return int
     */
    public function handle(): int
    {
        if (! $this->laravel->isLocal()) {
            $this->error('This command can only be run in the local environment.');

            return Command::FAILURE;
        }

        $character = $this->resolveTestCharacter();

        if (is_null($character)) {
            return Command::FAILURE;
        }

        $skill = $this->resolveSettableSkill($character);

        if (is_null($skill)) {
            return Command::FAILURE;
        }

        $level = $this->wholeNumberArgument('level');

        if (is_null($level) || ! $this->isValidLevel($skill, $level)) {
            return Command::FAILURE;
        }

        $xpShort = $this->wholeNumberArgument('xpShort');

        if (is_null($xpShort) || ! $this->isValidXpShort($xpShort)) {
            return Command::FAILURE;
        }

        $before = $skill->only($this->changedColumns());

        $this->updateSkill($skill, $level, $xpShort);
        $this->refreshCharacter($character);

        $this->printChanges($before, $skill->refresh()->only($this->changedColumns()));

        return Command::SUCCESS;
    }

    /**
     * Return the named character when its user's email ends in @test.com, printing an error otherwise.
     *
     * @return Character|null
     */
    private function resolveTestCharacter(): ?Character
    {
        $character = Character::where('name', $this->argument('name'))->first();

        if (is_null($character)) {
            $this->error('No character is named '.$this->argument('name').'.');

            return null;
        }

        if (! str_ends_with($character->user->email, '@test.com')) {
            $this->error('Only characters whose email ends in @test.com can be changed.');

            return null;
        }

        return $character;
    }

    /**
     * Return the character's named skill when it is trainable or a crafting skill, unlocked and not hidden, printing an error otherwise.
     *
     * @param Character $character
     * @return Skill|null
     */
    private function resolveSettableSkill(Character $character): ?Skill
    {
        $skillName = $this->argument('skill');

        $skill = $character->skills()->whereHas('baseSkill', function ($query) use ($skillName) {
            $query->where('name', $skillName);
        })->first();

        if (is_null($skill)) {
            $this->error('The character has no skill named '.$skillName.'.');

            return null;
        }

        if (! $skill->baseSkill->can_train && ! $this->isCraftingSkill($skill)) {
            $this->error('The '.$skillName.' skill is neither trainable nor a crafting skill.');

            return null;
        }

        if ($skill->is_locked) {
            $this->error('The '.$skillName.' skill is locked.');

            return null;
        }

        if ($skill->is_hidden) {
            $this->error('The '.$skillName.' skill is hidden.');

            return null;
        }

        return $skill;
    }

    /**
     * Return the argument as a whole number, printing an error when it is not one.
     *
     * @param string $argument
     * @return int|null
     */
    private function wholeNumberArgument(string $argument): ?int
    {
        $value = filter_var($this->argument($argument), FILTER_VALIDATE_INT);

        if ($value === false) {
            $this->error('The '.$argument.' must be a whole number.');

            return null;
        }

        return $value;
    }

    /**
     * Determine whether the level is at least 2 and below the skill's max level, printing an error otherwise.
     *
     * @param Skill $skill
     * @param int $level
     * @return bool
     */
    private function isValidLevel(Skill $skill, int $level): bool
    {
        $maxLevel = $skill->baseSkill->max_level;

        if ($level < 2 || $level >= $maxLevel) {
            $this->error('The level must be from 2 to '.($maxLevel - 1).'.');

            return false;
        }

        return true;
    }

    /**
     * Determine whether one manual kill always covers the XP short, printing an error otherwise.
     *
     * @param int $xpShort
     * @return bool
     */
    private function isValidXpShort(int $xpShort): bool
    {
        if ($xpShort < 1 || $xpShort > 5) {
            $this->error('The XP short must be from 1 to 5.');

            return false;
        }

        return true;
    }

    /**
     * Determine whether the skill is one of the crafting skills.
     *
     * @param Skill $skill
     * @return bool
     */
    private function isCraftingSkill(Skill $skill): bool
    {
        return $skill->baseSkill->skillType()->isCrafting();
    }

    /**
     * Set the skill to the level with the game's XP needed for that level and the XP the given amount short.
     *
     * @param Skill $skill
     * @param int $level
     * @param int $xpShort
     * @return void
     */
    private function updateSkill(Skill $skill, int $level, int $xpShort): void
    {
        $xpMax = $this->xpNeededForLevel($skill, $level);

        $skill->update([
            'level' => $level,
            'xp_max' => $xpMax,
            'xp' => $xpMax - $xpShort,
        ]);
    }

    /**
     * Return the game's XP needed for the skill's next level: level x 10 for a trainable skill, 100 to 350 for a crafting skill.
     *
     * @param Skill $skill
     * @param int $level
     * @return int
     */
    private function xpNeededForLevel(Skill $skill, int $level): int
    {
        if ($skill->baseSkill->can_train) {
            return $level * 10;
        }

        return $this->randomNumberGenerator->numberBetween(100, 350);
    }

    /**
     * Rebuild the character's attack data and send its updated training skills.
     *
     * @param Character $character
     * @return void
     */
    private function refreshCharacter(Character $character): void
    {
        $character = $character->refresh();

        $this->updateCharacterAttackTypesHandler->updateCache($character);
        $this->updateCharacterSkillsService->updateCharacterSkills($character);
    }

    /**
     * Print each changed column's value before and after.
     *
     * @param array $before
     * @param array $after
     * @return void
     */
    private function printChanges(array $before, array $after): void
    {
        $rows = array_map(function (string $column) use ($before, $after) {
            return [$column, $before[$column], $after[$column]];
        }, $this->changedColumns());

        $this->table(['Column', 'Before', 'After'], $rows);
    }

    /**
     * Return the skill columns this command changes.
     *
     * @return array
     */
    private function changedColumns(): array
    {
        return ['level', 'xp', 'xp_max'];
    }
}
