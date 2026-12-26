<?php

namespace Tests\Feature\Game\Battle\Controllers\Api;

use App\Flare\Models\RaidBoss;
use App\Flare\Models\RaidBossParticipation;
use App\Game\Battle\Controllers\Api\RaidBattleController;
use App\Game\Battle\Jobs\AttackTimeOutJob;
use App\Game\Battle\Request\AttackTypeRequest;
use App\Game\Battle\Services\RaidBattleService;
use App\Game\BattleRewardProcessing\Jobs\BattleAttackHandler;
use App\Game\Character\Builders\InformationBuilders\CharacterStatBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateLocation;
use Tests\Traits\CreateMonster;
use Tests\Traits\CreateRaid;

class RaidBattleControllerTest extends TestCase
{
    use CreateItem, CreateLocation, CreateMonster, CreateRaid, RefreshDatabase;

    public function test_exhausted_participation_for_another_raid_does_not_block_current_raid_attack(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
        ]);
        $oldLocation = $this->createLocation([
            'game_map_id' => $character->map->game_map_id,
            'x' => 32,
            'y' => 32,
        ]);
        $oldRaid = $this->createRaid([
            'raid_boss_id' => $monster->id,
            'raid_boss_location_id' => $oldLocation->id,
        ]);
        $currentLocation = $this->createLocation([
            'game_map_id' => $character->map->game_map_id,
            'x' => 16,
            'y' => 16,
        ]);
        $currentRaid = $this->createRaid([
            'raid_boss_id' => $monster->id,
            'raid_boss_location_id' => $currentLocation->id,
        ]);
        $currentLocation->update([
            'raid_id' => $currentRaid->id,
        ]);
        RaidBoss::create([
            'raid_id' => $currentRaid->id,
            'raid_boss_id' => $monster->id,
            'boss_max_hp' => 100,
            'boss_current_hp' => 100,
            'raid_boss_deatils' => ['id' => $monster->id],
        ]);
        RaidBossParticipation::create([
            'character_id' => $character->id,
            'raid_id' => $currentRaid->id,
            'raid_boss_id' => RaidBoss::create([
                'raid_id' => $currentRaid->id,
                'raid_boss_id' => $monster->id,
                'boss_max_hp' => 100,
                'boss_current_hp' => 100,
            ])->id,
            'attacks_left' => 0,
            'damage_dealt' => 100,
            'killed_boss' => false,
        ]);

        $raidBattleService = Mockery::mock(RaidBattleService::class);
        $raidBattleService->shouldReceive('setRaidBossHealth')
            ->once()
            ->with(100)
            ->andReturnSelf();
        $raidBattleService->shouldReceive('fightRaidMonster')
            ->once()
            ->with($character, $monster->id, 'attack', true)
            ->andReturn([
                'status' => 200,
                'monster_current_health' => 90,
            ]);

        $request = new AttackTypeRequest;
        $request->merge([
            'attack_type' => 'attack',
        ]);

        $response = (new RaidBattleController($raidBattleService))->fightMonster($request, $character, $monster);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_raid_boss_setup_reads_the_real_raid_cache_and_starts_from_whole_character_health(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->inventoryManagement()
            ->giveItem($this->createItem(['type' => 'helmet', 'dur_mod' => 0.155]), true, 'helmet')
            ->getCharacter();
        $boss = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
        ]);
        $location = $this->createLocation([
            'game_map_id' => $character->map->game_map_id,
            'x' => 16,
            'y' => 16,
        ]);
        $raid = $this->createRaid([
            'raid_boss_id' => $boss->id,
            'raid_boss_location_id' => $location->id,
        ]);
        $location->update(['raid_id' => $raid->id]);
        RaidBoss::create([
            'raid_id' => $raid->id,
            'raid_boss_id' => $boss->id,
            'boss_max_hp' => 100,
            'boss_current_hp' => 80,
        ]);

        $builtHealth = resolve(CharacterStatBuilder::class)->setCharacter($character->refresh())->buildHealth();

        $response = $this->actingAs($character->user)->getJson('/api/raid-fight-participation/'.$character->id.'/'.$boss->id);

        $response->assertOk();
        $this->assertNotEquals(round($builtHealth), $builtHealth);
        $this->assertEquals(round($builtHealth), $response->json('character_max_health'));
        $this->assertEquals(round($builtHealth), $response->json('character_current_health'));
        $this->assertSame(100, $response->json('monster_max_health'));
        $this->assertSame(80, $response->json('monster_current_health'));
        $this->assertTrue($response->json('is_raid_boss'));
        $this->assertIsString($response->json('highest_element'));
    }

    public function test_raid_critter_setup_reads_the_real_raid_cache_and_starts_from_whole_character_health(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->inventoryManagement()
            ->giveItem($this->createItem(['type' => 'helmet', 'dur_mod' => 0.155]), true, 'helmet')
            ->getCharacter();
        $critter = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => false,
            'is_raid_monster' => true,
        ]);

        $builtHealth = resolve(CharacterStatBuilder::class)->setCharacter($character->refresh())->buildHealth();

        $response = $this->actingAs($character->user)->getJson('/api/raid-fight-participation/'.$character->id.'/'.$critter->id);

        $response->assertOk();
        $this->assertNotEquals(round($builtHealth), $builtHealth);
        $this->assertEquals(round($builtHealth), $response->json('character_max_health'));
        $this->assertGreaterThan(0, $response->json('monster_max_health'));
        $this->assertSame($response->json('monster_max_health'), $response->json('monster_current_health'));
        $this->assertFalse($response->json('is_raid_boss'));
        $this->assertIsString($response->json('highest_element'));
    }

    public function test_raid_boss_setup_away_from_an_active_raid_returns_an_empty_response(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $boss = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
        ]);

        $response = $this->actingAs($character->user)->getJson('/api/raid-fight-participation/'.$character->id.'/'.$boss->id);

        $response->assertOk();
        $this->assertSame([], $response->json());
    }

    public function test_attacking_a_raid_boss_away_from_an_active_raid_is_refused(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $boss = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
        ]);

        $response = $this->actingAs($character->user)->postJson('/api/raid-fight/'.$character->id.'/'.$boss->id, [
            'attack_type' => 'attack',
        ]);

        $response->assertStatus(422);
        $this->assertSame('No Raid Boss was found ...', $response->json('message'));
    }

    public function test_attacking_a_raid_boss_with_no_attacks_left_is_refused(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $boss = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
        ]);
        $location = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 16, 'y' => 16]);
        $raid = $this->createRaid(['raid_boss_id' => $boss->id, 'raid_boss_location_id' => $location->id]);
        $location->update(['raid_id' => $raid->id]);
        $raidBoss = RaidBoss::create([
            'raid_id' => $raid->id,
            'raid_boss_id' => $boss->id,
            'boss_max_hp' => 100,
            'boss_current_hp' => 100,
        ]);
        RaidBossParticipation::create([
            'character_id' => $character->id,
            'raid_id' => $raid->id,
            'raid_boss_id' => $raidBoss->id,
            'attacks_left' => 0,
            'damage_dealt' => 100,
            'killed_boss' => false,
        ]);

        $response = $this->actingAs($character->user)->postJson('/api/raid-fight/'.$character->id.'/'.$boss->id, [
            'attack_type' => 'attack',
        ]);

        $response->assertStatus(422);
        $this->assertSame('Error! You cannot attack until tomorrow. Out of attacks!', $response->json('message'));
    }

    public function test_killing_a_raid_critter_through_the_route_hands_the_kill_to_battle_rewards(): void
    {
        Queue::fake([BattleAttackHandler::class, AttackTimeOutJob::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->attackDataManagement()
            ->setUpDeterministicAttackData()->setWeaponDamage(100)->getCharacter();
        $critter = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => false,
            'is_raid_monster' => true,
            'health_range' => '1-1',
            'agi' => 0,
            'dodge' => 0,
            'ambush_chance' => 0,
            'ambush_resistance' => 1,
        ]);

        $response = $this->actingAs($character->user)->postJson('/api/raid-fight/'.$character->id.'/'.$critter->id, [
            'attack_type' => 'attack',
        ]);

        $response->assertOk();
        $this->assertSame(0, $response->json('monster_current_health'));
        $this->assertNotEmpty($response->json('messages'));
        Queue::assertPushed(BattleAttackHandler::class);
    }
}
