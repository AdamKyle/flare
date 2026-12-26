<?php

namespace Tests\Unit\Game\Battle\Services;

use App\Flare\Models\RaidBoss;
use App\Flare\Models\RaidBossParticipation;
use App\Game\Battle\Jobs\AttackTimeOutJob;
use App\Game\Battle\Services\RaidBattleService;
use App\Game\BattleRewardProcessing\Jobs\BattleAttackHandler;
use App\Game\BattleRewardProcessing\Jobs\RaidBossRewardHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateGameMap;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateLocation;
use Tests\Traits\CreateMonster;
use Tests\Traits\CreateRaid;

class RaidBattleServiceTest extends TestCase
{
    use CreateGameMap, CreateItem, CreateLocation, CreateMonster, CreateRaid, RefreshDatabase;

    public function test_raid_boss_setup_shows_five_attacks_when_only_another_raid_has_participation(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
        ]);
        $oldLocation = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 32]);
        $currentLocation = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 48, 'y' => 48]);
        $oldRaid = $this->createRaid(['raid_boss_id' => $monster->id, 'raid_boss_location_id' => $oldLocation->id]);
        $currentRaid = $this->createRaid(['raid_boss_id' => $monster->id, 'raid_boss_location_id' => $currentLocation->id]);
        $raidBoss = RaidBoss::create([
            'raid_id' => $currentRaid->id,
            'raid_boss_id' => $monster->id,
            'boss_max_hp' => 100,
            'boss_current_hp' => 100,
        ]);
        RaidBossParticipation::create([
            'character_id' => $character->id,
            'raid_id' => $oldRaid->id,
            'raid_boss_id' => RaidBoss::create([
                'raid_id' => $oldRaid->id,
                'raid_boss_id' => $monster->id,
                'boss_max_hp' => 100,
                'boss_current_hp' => 100,
            ])->id,
            'attacks_left' => 0,
            'damage_dealt' => 100,
            'killed_boss' => false,
        ]);

        $result = resolve(RaidBattleService::class)->setUpRaidBossBattle($character, $raidBoss);

        $this->assertSame(5, $result['attacks_left']);
    }

    public function test_raid_boss_setup_for_a_boss_missing_from_the_raid_cache_returns_an_error(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $monster = $this->createMonster(['game_map_id' => $otherMap->id, 'is_raid_boss' => true, 'is_raid_monster' => false]);
        $location = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 32]);
        $raid = $this->createRaid(['raid_boss_id' => $monster->id, 'raid_boss_location_id' => $location->id]);
        $raidBoss = RaidBoss::create(['raid_id' => $raid->id, 'raid_boss_id' => $monster->id]);

        $result = resolve(RaidBattleService::class)->setUpRaidBossBattle($character, $raidBoss);

        $this->assertSame(422, $result['status']);
        $this->assertSame('Failed to fetch raid monster from cache.', $result['message']);
    }

    public function test_raid_critter_setup_for_a_critter_missing_from_the_raid_cache_returns_an_error(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $monster = $this->createMonster(['game_map_id' => $otherMap->id, 'is_raid_boss' => false, 'is_raid_monster' => true]);

        $result = resolve(RaidBattleService::class)->setUpRaidCritterMonster($character, $monster);

        $this->assertSame(422, $result['status']);
        $this->assertSame('Failed to fetch raid monster from cache.', $result['message']);
    }

    public function test_raid_fight_against_a_critter_missing_from_the_raid_cache_returns_an_error(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $otherMap = $this->createGameMap(['name' => 'Labyrinth', 'default' => false]);
        $monster = $this->createMonster(['game_map_id' => $otherMap->id, 'is_raid_boss' => false, 'is_raid_monster' => true]);

        $result = resolve(RaidBattleService::class)->fightRaidMonster($character, $monster->id, 'attack');

        $this->assertSame(422, $result['status']);
        $this->assertSame('Failed to fetch raid monster from cache.', $result['message']);
    }

    public function test_first_attack_creates_current_raid_participation_without_changing_old_raid(): void
    {
        Queue::fake([BattleAttackHandler::class, RaidBossRewardHandler::class, AttackTimeOutJob::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->attackDataManagement()
            ->setUpDeterministicAttackData()->getCharacter();
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
            'ambush_chance' => 0,
            'ambush_resistance' => 1,
        ]);
        $oldLocation = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 32, 'y' => 32]);
        $oldRaid = $this->createRaid(['raid_boss_id' => $monster->id, 'raid_boss_location_id' => $oldLocation->id]);
        $currentLocation = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 16, 'y' => 16]);
        $currentRaid = $this->createRaid(['raid_boss_id' => $monster->id, 'raid_boss_location_id' => $currentLocation->id]);
        $currentLocation->update(['raid_id' => $currentRaid->id]);
        $currentRaidBoss = RaidBoss::create([
            'raid_id' => $currentRaid->id,
            'raid_boss_id' => $monster->id,
        ]);
        $oldParticipation = RaidBossParticipation::create([
            'character_id' => $character->id,
            'raid_id' => $oldRaid->id,
            'raid_boss_id' => RaidBoss::create([
                'raid_id' => $oldRaid->id,
                'raid_boss_id' => $monster->id,
                'boss_max_hp' => 100,
                'boss_current_hp' => 100,
            ])->id,
            'attacks_left' => 0,
            'damage_dealt' => 100,
            'killed_boss' => false,
        ]);
        $raidBattleService = resolve(RaidBattleService::class);
        $raidBattleService->setUpRaidBossBattle($character, $currentRaidBoss);
        $currentRaidBoss->update(['boss_max_hp' => 1_000_000, 'boss_current_hp' => 1_000_000]);

        $raidBattleService->setRaidBossHealth(1_000_000)->fightRaidMonster($character->refresh(), $monster->id, 'attack', true);

        $currentParticipation = RaidBossParticipation::where('character_id', $character->id)
            ->where('raid_id', $currentRaid->id)
            ->first();

        $this->assertNotNull($currentParticipation);
        $this->assertSame($currentRaidBoss->id, $currentParticipation->raid_boss_id);
        $this->assertSame(4, $currentParticipation->attacks_left);
        $this->assertSame(0, $oldParticipation->refresh()->attacks_left);
    }

    public function test_normal_raid_critter_death_dispatches_battle_attack_handler_immediately(): void
    {
        Queue::fake([BattleAttackHandler::class, RaidBossRewardHandler::class, AttackTimeOutJob::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->attackDataManagement()
            ->setUpDeterministicAttackData()->setWeaponDamage(100)->getCharacter();
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => false,
            'is_raid_monster' => true,
            'health_range' => '1-1',
            'agi' => 0,
            'dodge' => 0,
            'ambush_chance' => 0,
            'ambush_resistance' => 1,
        ]);

        $result = resolve(RaidBattleService::class)->fightRaidMonster($character, $monster->id, 'attack');

        $this->assertSame(0, $result['monster_current_health']);
        Queue::assertPushed(BattleAttackHandler::class, function (BattleAttackHandler $job): bool {
            return $job->queue === 'battle_reward_processing'
                && $job->connection === 'battle_reward_processing'
                && is_null($job->delay);
        });
    }

    public function test_pre_attack_ambush_raid_critter_death_dispatches_battle_attack_handler_immediately(): void
    {
        Queue::fake([BattleAttackHandler::class, RaidBossRewardHandler::class, AttackTimeOutJob::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->inventoryManagement()
            ->giveItem($this->createItem(['type' => 'trinket', 'ambush_chance' => 1.0]), true, 'trinket')
            ->getCharacter();
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => false,
            'is_raid_monster' => true,
            'health_range' => '1-1',
            'ambush_resistance' => 0,
        ]);

        $result = resolve(RaidBattleService::class)->fightRaidMonster($character, $monster->id, 'attack');

        $this->assertSame(0, $result['monster_current_health']);
        $this->assertContains('Your ambush has slaughtered the enemy!', array_column($result['messages'], 'message'));
        Queue::assertPushed(BattleAttackHandler::class, function (BattleAttackHandler $job): bool {
            return $job->queue === 'battle_reward_processing'
                && $job->connection === 'battle_reward_processing'
                && is_null($job->delay);
        });
    }

    public function test_pre_attack_raid_boss_already_at_zero_health_dispatches_delayed_raid_boss_reward_handler(): void
    {
        Queue::fake([BattleAttackHandler::class, RaidBossRewardHandler::class, AttackTimeOutJob::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation(16, 16)->getCharacter();
        $monster = $this->createMonster([
            'game_map_id' => $character->map->game_map_id,
            'is_raid_boss' => true,
            'is_raid_monster' => false,
        ]);
        $currentLocation = $this->createLocation(['game_map_id' => $character->map->game_map_id, 'x' => 16, 'y' => 16]);
        $currentRaid = $this->createRaid(['raid_boss_id' => $monster->id, 'raid_boss_location_id' => $currentLocation->id]);
        $currentLocation->update(['raid_id' => $currentRaid->id]);
        $raidBoss = RaidBoss::create([
            'raid_id' => $currentRaid->id,
            'raid_boss_id' => $monster->id,
        ]);
        $raidBattleService = resolve(RaidBattleService::class);
        $raidBattleService->setUpRaidBossBattle($character, $raidBoss);
        $raidBoss->update(['boss_current_hp' => 0]);

        $raidBattleService->setRaidBossHealth(100)->fightRaidMonster($character->refresh(), $monster->id, 'attack', true);

        Queue::assertPushed(RaidBossRewardHandler::class, function (RaidBossRewardHandler $job): bool {
            return $job->queue === 'battle_reward_processing'
                && $job->connection === 'battle_reward_processing'
                && ! is_null($job->delay);
        });
    }
}
