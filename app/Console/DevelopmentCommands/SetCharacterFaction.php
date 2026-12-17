<?php

namespace App\Console\DevelopmentCommands;

use App\Flare\Models\Character;
use App\Flare\Models\Faction;
use App\Game\Core\Values\FactionLevel;
use App\Game\Core\Values\FactionType;
use App\Game\Maps\Values\MapName;
use Illuminate\Console\Command;

class SetCharacterFaction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'set:character-faction {name} {map} {level} {pointsShort}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set a local @test.com character\'s faction on one map to a level, a set number of points short of the next level';

    /**
     * Set the named test character's faction for the map to the level and points short, printing each column before and after.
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

        $level = $this->wholeNumberArgument('level');

        if (is_null($level) || ! $this->isValidLevel($level)) {
            return Command::FAILURE;
        }

        $pointsShort = $this->wholeNumberArgument('pointsShort');

        if (is_null($pointsShort) || ! $this->isValidPointsShort($level, $pointsShort)) {
            return Command::FAILURE;
        }

        $faction = $this->resolveFaction($character);

        if (is_null($faction)) {
            return Command::FAILURE;
        }

        $before = $faction->only($this->changedColumns());

        $this->updateFaction($faction, $level, $pointsShort);

        $this->printChanges($before, $faction->refresh()->only($this->changedColumns()));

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
     * Determine whether the level is from 0 to below the max faction level, printing an error otherwise.
     *
     * @param int $level
     * @return bool
     */
    private function isValidLevel(int $level): bool
    {
        if ($level < 0 || FactionLevel::isMaxLevel($level)) {
            $this->error('The level must be from 0 to '.(FactionLevel::MAX_LEVEL - 1).'.');

            return false;
        }

        return true;
    }

    /**
     * Determine whether one manual kill at the level covers the points short, printing an error otherwise.
     *
     * @param int $level
     * @param int $pointsShort
     * @return bool
     */
    private function isValidPointsShort(int $level, int $pointsShort): bool
    {
        $pointsPerKill = FactionLevel::gatPointsPerLevel($level);

        if ($pointsShort < 1 || $pointsShort > $pointsPerKill) {
            $this->error('The points short must be from 1 to '.$pointsPerKill.' at level '.$level.'.');

            return false;
        }

        return true;
    }

    /**
     * Return the character's faction row for the named map when it is not maxed, printing an error otherwise.
     *
     * @param Character $character
     * @return Faction|null
     */
    private function resolveFaction(Character $character): ?Faction
    {
        $mapName = MapName::tryFrom($this->argument('map'));

        if (is_null($mapName)) {
            $this->error('No map is named '.$this->argument('map').'.');

            return null;
        }

        $faction = $character->factions()->whereHas('gameMap', function ($query) use ($mapName) {
            $query->where('name', $mapName->value);
        })->first();

        if (is_null($faction)) {
            $this->error('The character has no faction for '.$mapName->value.'.');

            return null;
        }

        if ($faction->maxed) {
            $this->error('The '.$mapName->value.' faction is maxed and cannot be changed.');

            return null;
        }

        return $faction;
    }

    /**
     * Set the faction to the level with its points needed, title and the current points the given amount short.
     *
     * @param Faction $faction
     * @param int $level
     * @param int $pointsShort
     * @return void
     */
    private function updateFaction(Faction $faction, int $level, int $pointsShort): void
    {
        $pointsNeeded = FactionLevel::getPointsNeeded($level);

        $faction->update([
            'current_level' => $level,
            'points_needed' => $pointsNeeded,
            'current_points' => $pointsNeeded - $pointsShort,
            'title' => FactionType::getTitle($level),
        ]);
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
     * Return the faction columns this command changes.
     *
     * @return array
     */
    private function changedColumns(): array
    {
        return ['current_level', 'points_needed', 'current_points', 'title'];
    }
}
