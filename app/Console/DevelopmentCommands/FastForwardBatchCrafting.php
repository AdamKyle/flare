<?php

namespace App\Console\DevelopmentCommands;

use App\Flare\Models\BatchCrafting;
use App\Flare\Models\Character;
use Illuminate\Console\Command;

class FastForwardBatchCrafting extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fast-forward:batch-crafting {name} {hours}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Move a local @test.com character\'s running or most recent experience batch crafting start back by a number of hours';

    /**
     * Move the named test character's experience batch start back by the hours, printing the start before and after.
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

        $hours = $this->resolveHours();

        if (is_null($hours)) {
            return Command::FAILURE;
        }

        $batchCrafting = $this->resolveExperienceBatch($character);

        if (is_null($batchCrafting)) {
            return Command::FAILURE;
        }

        $before = $batchCrafting->started_at->toDateTimeString();

        $batchCrafting->update(['started_at' => $batchCrafting->started_at->copy()->subHours($hours)]);

        $this->table(['Column', 'Before', 'After'], [
            ['started_at', $before, $batchCrafting->refresh()->started_at->toDateTimeString()],
        ]);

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
     * Return the hours argument when it is a whole number from 1 to 24, printing an error otherwise.
     *
     * @return int|null
     */
    private function resolveHours(): ?int
    {
        $hours = filter_var($this->argument('hours'), FILTER_VALIDATE_INT);

        if ($hours === false || $hours < 1 || $hours > 24) {
            $this->error('The hours must be a whole number from 1 to 24.');

            return null;
        }

        return $hours;
    }

    /**
     * Return the character's running experience batch, or its most recently started one, printing an error when it has none.
     *
     * @param Character $character
     * @return BatchCrafting|null
     */
    private function resolveExperienceBatch(Character $character): ?BatchCrafting
    {
        $experienceBatches = BatchCrafting::where('character_id', $character->id)
            ->whereNotNull('started_at')
            ->orderByDesc('started_at')
            ->get()
            ->filter(fn (BatchCrafting $batchCrafting): bool => $batchCrafting->isExperienceRun());

        $batchCrafting = $experienceBatches->first(fn (BatchCrafting $batchCrafting): bool => $batchCrafting->isRunning())
            ?? $experienceBatches->first();

        if (is_null($batchCrafting)) {
            $this->error('The character has no started batch crafting run in experience mode. Start one in the game first.');

            return null;
        }

        return $batchCrafting;
    }
}
