<?php

namespace App\Flare\GameImporter\Console\Commands;

use App\Flare\GameImporter\Services\GameMapImportService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MassImportCustomData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mass:import-game-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports Game Data in a specific way defined by the programmer';

    /**
     * @param GameMapImportService $gameMapImportService
     */
    public function __construct(private readonly GameMapImportService $gameMapImportService)
    {
        parent::__construct();
    }

    /**
     * Anonymise a local database first, then run the 2.0 release import stages in order, stopping at the first stage that fails.
     *
     * @return int
     *
     * @throws Exception
     */
    public function handle(): int
    {
        $exitCode = $this->anonymiseDevelopmentDatabase();

        if ($exitCode !== self::SUCCESS) {
            return $exitCode;
        }

        $exitCode = $this->runStages([
            ['Import World Gems', 'import:game-data', ['dirName' => 'World Gems']],
            ['Import Location Templates', 'import:game-data', ['dirName' => 'Location Templates']],
            ['Reset Guide Quests', 'guide-quest-rebuild:remove-all-guide-quests', []],
            ['Import Quests', 'import:game-data', ['dirName' => 'Quests']],
            ['Import Monsters', 'import:game-data', ['dirName' => 'Monsters']],
            ['Remove racial stat bonuses', 'remove:racial-stat-bonuses', []],
        ]);

        if ($exitCode !== self::SUCCESS) {
            return $exitCode;
        }

        if (config('app.env') !== 'production') {
            $this->importBaseGameMaps();
        }

        return $this->runStages([
            ['Restore base Game Map pieces', 'break:maps-into-pieces', []],
            ['Synchronize Gem Worlds', 'create:gem-worlds', []],
            ['Remove all character Gems and compensate players', 'gem-rebuild:remove-alll-gems', []],
            ['Create Character attack data', 'create:character-attack-data', []],
            ['Generate Monster cache', 'generate:monster-cache', []],
            ['Create Quest cache', 'create:quest-cache', []],
            ['Reset login statistics', 'login-statistics:reset', []],
        ]);
    }

    /**
     * Run the anonymise stage on a local install only, reporting it as skipped anywhere else.
     *
     * @return int
     */
    private function anonymiseDevelopmentDatabase(): int
    {
        if (config('app.env') !== 'local') {
            $this->line('SKIPPED: Anonymise development database (not local)');

            return self::SUCCESS;
        }

        return $this->runStage('Anonymise development database', 'anonymise:development-database');
    }

    /**
     * Run each label, command, and parameters stage in order, returning the first failing exit code or success.
     *
     * @param array $stages
     * @return int
     */
    private function runStages(array $stages): int
    {
        foreach ($stages as [$label, $command, $parameters]) {
            $exitCode = $this->runStage($label, $command, $parameters);

            if ($exitCode !== self::SUCCESS) {
                return $exitCode;
            }
        }

        return self::SUCCESS;
    }

    /**
     * Run a single Artisan bootstrap stage, surfacing its output and reporting its outcome.
     *
     * @param string $label
     * @param string $command
     * @param array $parameters
     * @return int
     */
    private function runStage(string $label, string $command, array $parameters = []): int
    {
        $this->line('START: '.$label);

        $exitCode = Artisan::call($command, $parameters);

        $output = trim(Artisan::output());

        if ($output !== '') {
            $this->line($output);
        }

        if ($exitCode === self::SUCCESS) {
            $this->info('COMPLETE: '.$label);

            return $exitCode;
        }

        $this->error('FAILED: '.$label.' (exit code '.$exitCode.')');

        return $exitCode;
    }

    /**
     * Import the base Game Maps outside production, reporting the stage like an Artisan stage.
     *
     * @return void
     *
     * @throws Exception
     */
    private function importBaseGameMaps(): void
    {
        $this->line('START: Import base Game Maps');

        $this->gameMapImportService->importGameMaps();

        $this->info('COMPLETE: Import base Game Maps');
    }
}
