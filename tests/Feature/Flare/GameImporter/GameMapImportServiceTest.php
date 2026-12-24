<?php

namespace Tests\Feature\Flare\GameImporter;

use App\Flare\GameImporter\Services\GameMapImportService;
use Tests\TestCase;

class GameMapImportServiceTest extends TestCase
{
    public function test_orders_base_map_files_by_progression(): void
    {
        $orderedFiles = resolve(GameMapImportService::class)->orderByProgression([
            'The Ice Plane.png',
            'Delusional Memories.png',
            'Hell.png',
            'Labyrinth.png',
            'Twisted Memories.png',
            'Purgatory.png',
            'Dungeons.png',
            'Shadow Plane.png',
            'Surface.png',
        ]);

        $this->assertSame([
            'Surface.png',
            'Labyrinth.png',
            'Dungeons.png',
            'Shadow Plane.png',
            'Hell.png',
            'Purgatory.png',
            'The Ice Plane.png',
            'Twisted Memories.png',
            'Delusional Memories.png',
        ], $orderedFiles);
    }
}
