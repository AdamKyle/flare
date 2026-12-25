<?php

namespace App\Flare\GameImporter\Console\Commands;

use App\Admin\Import\LocationTemplates\LocationTemplatesImport;
use App\Admin\LocationGems\Imports\LocationGemsImport;
use App\Admin\MapGems\Imports\MapGemsImport;
use App\Flare\GameImporter\Services\GameMapImportService;
use App\Flare\GameImporter\Values\ExcelMapper;
use App\Flare\Models\GameMap;
use App\Game\Maps\Values\MapName;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File as FileFacade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ImportGameData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:game-data {dirName?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports Game Data';

    /**
     * @param GameMapImportService $gameMapImportService
     */
    public function __construct(private readonly GameMapImportService $gameMapImportService)
    {
        parent::__construct();
    }

    /**
     * Import a single named directory, or run the full ordered game data import.
     *
     * @param ExcelMapper $excelMapper
     * @return void
     */
    public function handle(ExcelMapper $excelMapper): void
    {
        ini_set('memory_limit', '-1');

        $this->line('Fetching files ...');

        $files = $this->fetchFiles();

        $dirNameForReImport = $this->argument('dirName');

        if (! is_null($dirNameForReImport)) {
            $this->reImportDirectory($excelMapper, $files, Str::title($dirNameForReImport));

            return;
        }

        $this->importAll($excelMapper, $files);
    }

    /**
     * Re-import a single named data-imports directory, reporting a missing directory.
     *
     * @param ExcelMapper $excelMapper
     * @param array $files
     * @param string $directoryName
     * @return void
     */
    private function reImportDirectory(ExcelMapper $excelMapper, array $files, string $directoryName): void
    {
        if ($directoryName === 'World Gems') {
            $this->line('Re importing: World Gems');
            $this->importWorldGems();
            $this->line('All done ...');

            return;
        }

        if (! isset($files[$directoryName])) {
            $this->error('No directory in data-imports for: '.$directoryName);

            return;
        }

        $this->line('Re importing: '.$directoryName);

        $this->import($excelMapper, $files[$directoryName], $directoryName);

        $this->line('All done ...');
    }

    /**
     * Run the full ordered game data import across every data-imports directory.
     *
     * @param ExcelMapper $excelMapper
     * @param array $files
     * @return void
     */
    private function importAll(ExcelMapper $excelMapper, array $files): void
    {
        $this->line('Importing maps ...');

        $this->gameMapImportService->importGameMaps();
        $this->importWorldMapGems();

        $this->import($excelMapper, $files['Locations Give Items'], 'Locations Give Items');

        $this->line('Importing non map speficic data ...');

        $this->importLocationTemplates();
        $this->import($excelMapper, $files['Core Imports'], 'Core Imports');
        $this->import($excelMapper, $files['Skills'], 'Skills');
        $this->import($excelMapper, $files['Items'], 'Items');
        $this->import($excelMapper, $files['Weapons'], 'Weapons');
        $this->import($excelMapper, $files['Armour'], 'Armour');

        // Some of these locations have items that are required:
        $this->import($excelMapper, $files['Locations Give Items'], 'Locations Give Items');

        $this->import($excelMapper, $files['Affixes'], 'Affixes');
        $this->import($excelMapper, $files['Kingdoms'], 'Kingdoms');
        $this->import($excelMapper, $files['Kingdom Passive Skills'], 'Kingdom Passive Skills');

        $this->line('Importing map spefic data ...');

        $this->importWorldLocationGems();
        $this->import($excelMapper, $files['Npcs'], 'Npcs');

        $this->applyBaseMapModifiers();

        $this->import($excelMapper, $files['Monsters'], 'Monsters');
        $this->import($excelMapper, $files['Raids'], 'Raids');
        $this->import($excelMapper, $files['Quests'], 'Quests');

        // Due to the way quests are ordered, and their dependencies on other quests we have to double import to make
        // sure all relationships are properly setup.
        $this->import($excelMapper, $files['Quests'], 'Quests');

        $this->line('All done! :D - Enjoy!');
    }

    /**
     * Apply each base map's modifiers and restrictions, leaving generated gem worlds unchanged.
     *
     * @return void
     */
    private function applyBaseMapModifiers(): void
    {
        $baseMaps = GameMap::whereIn('name', MapName::values())->get();

        foreach ($baseMaps as $baseMap) {
            $baseMap->update(MapName::from($baseMap->name)->getMapModifers());
        }
    }

    /**
     * Fetch the workbook paths grouped by import directory, in the order the mapper expects.
     *
     * @return array
     */
    private function fetchFiles(): array
    {
        $files = Storage::disk('data-imports')->allFiles();

        $result = [];

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) !== 'xlsx') {
                continue;
            }

            $path = pathinfo($file, PATHINFO_DIRNAME);

            $result[$path][] = $file;

            sort($result[$path]);
        }

        if (isset($result['Core Imports'])) {
            $result['Core Imports'] = $this->sortFilesByCustomOrder($result['Core Imports'], [
                'Core Imports/game_races.xlsx',
                'Core Imports/game_classes.xlsx',
                'Core Imports/class-specials.xlsx',
            ]);
        }

        $result['Kingdoms'] = array_reverse($result['Kingdoms']);

        return $result;
    }

    /**
     * Sort the files by an explicit import order, placing unmatched files last.
     *
     * @param array $files
     * @param array $order
     * @return array
     */
    private function sortFilesByCustomOrder(array $files, array $order): array
    {
        usort($files, function (string $firstFile, string $secondFile) use ($order) {
            $firstIndex = array_search($firstFile, $order, true);
            $secondIndex = array_search($secondFile, $order, true);

            if ($firstIndex === false) {
                $firstIndex = PHP_INT_MAX;
            }

            if ($secondIndex === false) {
                $secondIndex = PHP_INT_MAX;
            }

            return $firstIndex <=> $secondIndex;
        });

        return $files;
    }

    /**
     * Import each workbook of a directory through the mapper.
     *
     * @param ExcelMapper $excelMapper
     * @param array $files
     * @param string $directoryName
     * @return void
     */
    private function import(ExcelMapper $excelMapper, array $files, string $directoryName): void
    {
        foreach ($files as $index => $path) {
            $path = resource_path('data-imports').'/'.$path;

            $excelMapper->importFile($directoryName, $path, $index);
        }
    }

    /**
     * Import the World Gems map-gems workbook.
     *
     * @return void
     */
    private function importWorldMapGems(): void
    {
        $path = resource_path('data-imports').'/World Gems/map-gems.xlsx';

        Excel::import(new MapGemsImport(), $path);
    }

    /**
     * Import the World Gems location-gems workbook.
     *
     * @return void
     */
    private function importWorldLocationGems(): void
    {
        $path = resource_path('data-imports').'/World Gems/location-gems.xlsx';

        Excel::import(new LocationGemsImport(), $path);
    }

    /**
     * Import the Location Templates workbook.
     *
     * @return void
     */
    private function importLocationTemplates(): void
    {
        $path = resource_path('data-imports').'/Location Templates/location_templates.xlsx';

        Excel::import(new LocationTemplatesImport(), $path);
    }

    /**
     * Import the map-gems and location-gems workbooks in dependency order, reporting a missing file.
     *
     * @return void
     */
    private function importWorldGems(): void
    {
        $mapGemsPath = resource_path('data-imports').'/World Gems/map-gems.xlsx';
        $locationGemsPath = resource_path('data-imports').'/World Gems/location-gems.xlsx';

        if (! FileFacade::exists($mapGemsPath)) {
            $this->error('Missing file: resources/data-imports/World Gems/map-gems.xlsx');

            return;
        }

        if (! FileFacade::exists($locationGemsPath)) {
            $this->error('Missing file: resources/data-imports/World Gems/location-gems.xlsx');

            return;
        }

        $this->importWorldMapGems();
        $this->importWorldLocationGems();
    }
}
