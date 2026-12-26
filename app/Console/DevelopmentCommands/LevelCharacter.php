<?php

namespace App\Console\DevelopmentCommands;

use App\Flare\Models\Character;
use App\Game\Character\Builders\AttackBuilders\Handler\UpdateCharacterAttackTypesHandler;
use App\Game\Character\CharacterSheet\Events\UpdateCharacterBaseDetailsEvent;
use App\Game\Core\Services\CharacterService;
use Illuminate\Console\Command;

class LevelCharacter extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'level:character {id} {levels}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Level a local @test.com character by the given number of levels';

    /**
     * @param CharacterService $characterService
     * @param UpdateCharacterAttackTypesHandler $updateCharacterAttackTypesHandler
     */
    public function __construct(
        private readonly CharacterService $characterService,
        private readonly UpdateCharacterAttackTypesHandler $updateCharacterAttackTypesHandler,
    ) {
        parent::__construct();
    }

    /**
     * Level the test character, rebuild its attack data, send its new base details and print its final level.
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

        $this->levelCharacter($character, $this->argument('levels'));

        $character = $character->refresh();

        $this->updateCharacterAttackTypesHandler->updateCache($character);

        event(new UpdateCharacterBaseDetailsEvent($character));

        $this->line('All Done! Character leveled to: '.$character->level);

        return Command::SUCCESS;
    }

    /**
     * Return the character with the given id when its user's email ends in @test.com, printing an error otherwise.
     *
     * @return Character|null
     */
    private function resolveTestCharacter(): ?Character
    {
        $character = Character::find($this->argument('id'));

        if (is_null($character)) {
            $this->error('Character not found.');

            return null;
        }

        if (! str_ends_with($character->user->email, '@test.com')) {
            $this->error('Only characters whose email ends in @test.com can be changed.');

            return null;
        }

        return $character;
    }

    /**
     * Level the character up the given number of times, showing a progress bar.
     *
     * @param Character $character
     * @param string $levels
     * @return void
     */
    private function levelCharacter(Character $character, string $levels): void
    {
        $progressBar = $this->output->createProgressBar($levels);

        $progressBar->start();

        for ($levelsGained = 1; $levelsGained <= $levels; $levelsGained++) {
            $this->characterService->levelUpCharacter($character, 0);

            $progressBar->advance();
        }

        $progressBar->finish();

        $this->newLine();
    }
}
