<?php

namespace Tests\Unit\Game\Maps\Services;

use App\Flare\Models\Character;
use App\Game\Kingdoms\Events\UpdateGlobalMap;
use App\Game\Kingdoms\Jobs\GiveKingdomsToNPC;
use App\Game\Maps\Events\UpdateMapDetailsBroadcast;
use App\Game\Maps\Events\UpdateMapLocations;
use App\Game\Maps\Jobs\UpdateMapLocationsJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateKingdom;
use Tests\Traits\CreateLocation;
use Tests\Traits\CreateMonster;
use Tests\Traits\CreateRaid;

class LocationServiceMapDetailsTest extends TestCase
{
    use CreateGameMap, CreateKingdom, CreateLocation, CreateMonster, CreateRaid, RefreshDatabase;

    private ?CharacterFactory $characterFactory = null;

    private ?Character $character = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
        $this->character = $this->characterFactory->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
        $this->character = null;
    }

    public function test_lists_only_the_npc_owned_kingdoms_of_the_characters_map_in_the_map_details(): void
    {
        Event::fake([UpdateMapDetailsBroadcast::class, UpdateGlobalMap::class]);
        $kingdom = $this->characterFactory->kingdomManagement()->assignKingdom()->getKingdom();
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $this->createKingdom(['character_id' => null, 'npc_owned' => true, 'game_map_id' => $otherMap->id]);
        $this->createKingdom(['character_id' => null, 'npc_owned' => false, 'game_map_id' => $this->character->map->game_map_id]);

        GiveKingdomsToNPC::dispatch($this->character->user);

        Event::assertDispatched(UpdateMapDetailsBroadcast::class, fn (UpdateMapDetailsBroadcast $event) => $event->map_data['npc_kingdoms']->pluck('id')->all() === [$kingdom->id]);
    }

    public function test_describes_each_npc_owned_kingdom_with_its_position_and_name_only(): void
    {
        Event::fake([UpdateMapDetailsBroadcast::class, UpdateGlobalMap::class]);
        $this->characterFactory->kingdomManagement()->assignKingdom();

        GiveKingdomsToNPC::dispatch($this->character->user);

        Event::assertDispatched(UpdateMapDetailsBroadcast::class, fn (UpdateMapDetailsBroadcast $event) => collect($event->map_data['npc_kingdoms'][0]->getAttributes())->keys()->sort()->values()->all() === ['id', 'name', 'npc_owned', 'x_position', 'y_position']);
    }

    public function test_lists_the_locations_of_the_characters_map_in_the_map_details(): void
    {
        Event::fake([UpdateMapDetailsBroadcast::class, UpdateGlobalMap::class]);
        $this->characterFactory->kingdomManagement()->assignKingdom();
        $onMap = $this->createLocation(['game_map_id' => $this->character->map->game_map_id]);
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $this->createLocation(['game_map_id' => $otherMap->id]);

        GiveKingdomsToNPC::dispatch($this->character->user);

        Event::assertDispatched(UpdateMapDetailsBroadcast::class, fn (UpdateMapDetailsBroadcast $event) => collect($event->map_data['locations'])->pluck('id')->all() === [$onMap->id]);
    }

    public function test_sends_the_locations_of_the_map_and_the_corrupted_locations_of_the_raid(): void
    {
        Event::fake([UpdateMapLocations::class]);
        $onMap = $this->createLocation(['game_map_id' => $this->character->map->game_map_id]);
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $corrupted = $this->createLocation(['game_map_id' => $otherMap->id, 'is_corrupted' => true]);
        $healed = $this->createLocation(['game_map_id' => $otherMap->id, 'is_corrupted' => false]);
        $this->createLocation(['game_map_id' => $otherMap->id, 'is_corrupted' => true]);
        $raid = $this->createRaid([
            'raid_boss_id' => $this->createMonster(['game_map_id' => $this->character->map->game_map_id])->id,
            'raid_boss_location_id' => $corrupted->id,
            'corrupted_location_ids' => [$corrupted->id, $healed->id],
        ]);

        UpdateMapLocationsJob::dispatch($this->character->id, $raid->id);

        Event::assertDispatched(UpdateMapLocations::class, fn (UpdateMapLocations $event) => $event->locationData->pluck('id')->all() === [$onMap->id, $corrupted->id]);
    }

    public function test_sends_only_the_locations_of_the_map_when_no_raid_is_given(): void
    {
        Event::fake([UpdateMapLocations::class]);
        $onMap = $this->createLocation(['game_map_id' => $this->character->map->game_map_id]);
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $this->createLocation(['game_map_id' => $otherMap->id, 'is_corrupted' => true]);

        UpdateMapLocationsJob::dispatch($this->character->id);

        Event::assertDispatched(UpdateMapLocations::class, fn (UpdateMapLocations $event) => $event->locationData->pluck('id')->all() === [$onMap->id]);
    }
}
