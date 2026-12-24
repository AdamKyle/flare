<?php

namespace App\Flare\GameImporter\Services;

use App\Flare\Models\GameMap;
use App\Game\Maps\Values\MapName;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class GameMapImportService
{
    /**
     * Store each base Game Map image in progression order and create or update its Game Map record.
     *
     * @return void
     */
    public function importGameMaps(): void
    {
        $files = $this->orderByProgression(Storage::disk('data-maps')->allFiles());

        foreach ($files as $file) {
            $this->importGameMap($file);
        }
    }

    /**
     * Order the base Game Map image files from the first plane a player reaches to the last.
     *
     * @param array $files
     * @return array
     */
    public function orderByProgression(array $files): array
    {
        $correctOrder = [
            'Surface.png',
            'Labyrinth.png',
            'Dungeons.png',
            'Shadow Plane.png',
            'Hell.png',
            'Purgatory.png',
            'The Ice Plane.png',
            'Twisted Memories.png',
            'Delusional Memories.png',
        ];

        usort($files, function (string $firstFile, string $secondFile) use ($correctOrder): int {
            $firstIndex = array_search($firstFile, $correctOrder);
            $secondIndex = array_search($secondFile, $correctOrder);

            return $firstIndex - $secondIndex;
        });

        return $files;
    }

    /**
     * Store one base Game Map image and create or update its Game Map record.
     *
     * @param string $file
     * @return void
     */
    private function importGameMap(string $file): void
    {
        $fileName = pathinfo($file, PATHINFO_FILENAME);

        $path = Storage::disk('maps')->putFile($fileName, new File(resource_path('maps').'/'.$file));

        $mapValue = MapName::from($fileName);

        $gameMap = GameMap::where('name', $fileName)->first();

        if (! is_null($gameMap)) {
            $gameMap->update([
                'path' => $path,
            ]);

            return;
        }

        GameMap::create(array_merge([
            'name' => $fileName,
            'path' => $path,
            'default' => $mapValue->isSurface(),
            'kingdom_color' => MapName::kingdomColors()[$fileName],
        ], $mapValue->getMapModifers()));
    }
}
