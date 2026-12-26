<?php

namespace Tests\Unit\Flare\Models;

use App\Game\Monsters\Services\BuildMonsterCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateLocation;
use Tests\Traits\CreateMonster;
use Tests\Traits\CreateRaid;

class RaidTest extends TestCase
{
    use CreateLocation, CreateMonster, CreateRaid, RefreshDatabase;

    public function test_monsters_for_selection_returns_the_raid_boss_and_listed_critters_from_the_raid_cache(): void
    {
        $gameMap = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter()->map->gameMap;
        $boss = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => true, 'is_raid_monster' => false]);
        $critter = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => false, 'is_raid_monster' => true]);
        $bossLocation = $this->createLocation(['game_map_id' => $gameMap->id, 'x' => 32, 'y' => 32]);
        $raid = $this->createRaid([
            'raid_boss_id' => $boss->id,
            'raid_boss_location_id' => $bossLocation->id,
            'raid_monster_ids' => [$critter->id],
        ]);

        resolve(BuildMonsterCacheService::class)->buildRaidCache();

        $monsters = collect($raid->getMonstersForSelection($gameMap, [$bossLocation->id]));

        $this->assertEqualsCanonicalizing([$boss->id, $critter->id], $monsters->pluck('id')->all());
        $this->assertSame($boss->name.' (RAID BOSS)', $monsters->firstWhere('id', $boss->id)['name']);
    }

    public function test_monsters_for_selection_leaves_out_critters_the_raid_does_not_list(): void
    {
        $gameMap = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter()->map->gameMap;
        $boss = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => true, 'is_raid_monster' => false]);
        $listedCritter = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => false, 'is_raid_monster' => true]);
        $otherCritter = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => false, 'is_raid_monster' => true]);
        $bossLocation = $this->createLocation(['game_map_id' => $gameMap->id, 'x' => 32, 'y' => 32]);
        $raid = $this->createRaid([
            'raid_boss_id' => $boss->id,
            'raid_boss_location_id' => $bossLocation->id,
            'raid_monster_ids' => [$listedCritter->id],
        ]);

        resolve(BuildMonsterCacheService::class)->buildRaidCache();

        $monsterIds = collect($raid->getMonstersForSelection($gameMap, [$bossLocation->id]))->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$boss->id, $listedCritter->id], $monsterIds);
    }

    public function test_monsters_for_selection_leaves_out_the_raid_boss_away_from_its_location(): void
    {
        $gameMap = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter()->map->gameMap;
        $boss = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => true, 'is_raid_monster' => false]);
        $critter = $this->createMonster(['game_map_id' => $gameMap->id, 'is_raid_boss' => false, 'is_raid_monster' => true]);
        $bossLocation = $this->createLocation(['game_map_id' => $gameMap->id, 'x' => 32, 'y' => 32]);
        $otherLocation = $this->createLocation(['game_map_id' => $gameMap->id, 'x' => 48, 'y' => 48]);
        $raid = $this->createRaid([
            'raid_boss_id' => $boss->id,
            'raid_boss_location_id' => $bossLocation->id,
            'raid_monster_ids' => [$critter->id],
        ]);

        resolve(BuildMonsterCacheService::class)->buildRaidCache();

        $monsterIds = collect($raid->getMonstersForSelection($gameMap, [$otherLocation->id]))->pluck('id')->all();

        $this->assertSame([$critter->id], $monsterIds);
    }
}
