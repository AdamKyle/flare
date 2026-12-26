<?php

namespace Tests\Unit\Game\Automation\FactionLoyalty\Jobs;

use App\Flare\Models\CharacterAutomation;
use App\Flare\Models\FactionLoyaltyAutomation;
use App\Flare\Models\FactionLoyaltyAutomationWarning;
use App\Flare\Models\Session;
use App\Game\Automation\Events\AutomationLogUpdate;
use App\Game\Automation\FactionLoyalty\Enums\AutomatedCraftingResultType;
use App\Game\Automation\FactionLoyalty\Enums\AutomatedFightResultType;
use App\Game\Automation\FactionLoyalty\Jobs\AutomatedFactionLoyalty;
use App\Game\Automation\Values\AutomationType;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\BattleRewardProcessing\Jobs\ProcessCharacterBattleRewardQueue;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Combat\Values\AttackType;
use App\Game\Skills\Services\SkillBonusService;
use App\Game\Skills\Services\SkillCheckService;
use App\Game\Skills\Values\SkillTypeValue;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Mockery;
use Tests\Setup\Character\CharacterFactory;
use Tests\Setup\FactionLoyalty\FactionLoyaltyFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateFactionLoyaltyAutomation;
use Tests\Traits\CreateGameSkill;

class AutomatedFactionLoyaltyTest extends TestCase
{
    use CreateCharacterAutomation, CreateFactionLoyaltyAutomation, CreateGameSkill, RefreshDatabase;

    public function test_missing_exact_character_automation_does_not_delete_newer_active_faction_loyalty_automation(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character)->createAutomation();
        $newerCharacterAutomation = $factory->getCharacterAutomation();
        $newerFactionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $character->update(['can_craft' => false]);
        AutomatedFactionLoyalty::dispatch($character->id, $newerCharacterAutomation->id + 1000, $newerFactionLoyaltyAutomation->id + 1000, 1);

        $this->assertNotNull($newerCharacterAutomation->fresh());
        $this->assertNull($newerFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertFalse($character->refresh()->can_craft);
    }

    public function test_missing_exact_faction_loyalty_automation_does_not_delete_newer_active_faction_loyalty_automation(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character)->createAutomation();
        $newerCharacterAutomation = $factory->getCharacterAutomation();
        $newerFactionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $staleCharacterAutomation = $this->createCharacterAutomation([
            'character_id' => $character->id,
            'type' => AutomationType::FACTION_LOYALTY->value,
            'started_at' => now()->subMinute(),
            'completed_at' => now()->addHour(),
            'attack_type' => AttackType::ATTACK->value,
        ]);
        $character->update(['can_craft' => false]);
        AutomatedFactionLoyalty::dispatch($character->id, $staleCharacterAutomation->id, $newerFactionLoyaltyAutomation->id + 1000, 1);

        $this->assertNotNull($newerCharacterAutomation->fresh());
        $this->assertNull($newerFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertFalse($character->refresh()->can_craft);
    }

    public function test_completed_exact_faction_loyalty_automation_does_not_delete_newer_active_faction_loyalty_automation(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character)->createAutomation();
        $newerCharacterAutomation = $factory->getCharacterAutomation();
        $newerFactionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $staleCharacterAutomation = $this->createCharacterAutomation([
            'character_id' => $character->id,
            'type' => AutomationType::FACTION_LOYALTY->value,
            'started_at' => now()->subMinute(),
            'completed_at' => now()->addHour(),
            'attack_type' => AttackType::ATTACK->value,
        ]);
        $completedFactionLoyaltyAutomation = $this->createFactionLoyaltyAutomation([
            'character_automation_id' => $staleCharacterAutomation->id,
            'character_id' => $character->id,
            'faction_loyalty_npc_id' => $factory->getAssistingFactionLoyaltyNpc()->id,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);
        $character->update(['can_craft' => false]);
        AutomatedFactionLoyalty::dispatch($character->id, $staleCharacterAutomation->id, $completedFactionLoyaltyAutomation->id, 1);

        $this->assertNotNull($newerCharacterAutomation->fresh());
        $this->assertNull($newerFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertFalse($character->refresh()->can_craft);
    }

    public function test_expired_exact_character_automation_ends_only_exact_automation(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character)->createAutomation();
        $exactCharacterAutomation = $factory->getCharacterAutomation();
        $exactFactionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $exactCharacterAutomation->update(['completed_at' => now()->subSecond()]);
        $unrelatedAutomation = $this->createCharacterAutomation([
            'character_id' => $character->id,
            'type' => AutomationType::EXPLORING->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
            'attack_type' => AttackType::ATTACK->value,
        ]);
        AutomatedFactionLoyalty::dispatch($character->id, $exactCharacterAutomation->id, $exactFactionLoyaltyAutomation->id, 1);

        $this->assertNull($exactCharacterAutomation->fresh());
        $this->assertNotNull($exactFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertNotNull($unrelatedAutomation->fresh());
    }

    public function test_stale_job_leaves_the_newer_automation_and_the_character_untouched(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character);
        $oldCharacterAutomation = $this->createCharacterAutomation([
            'character_id' => $character->id,
            'type' => AutomationType::FACTION_LOYALTY->value,
            'started_at' => now()->subMinute(),
            'completed_at' => now()->addHour(),
            'attack_type' => AttackType::ATTACK->value,
        ]);
        $oldFactionLoyaltyAutomation = $this->createFactionLoyaltyAutomation([
            'character_automation_id' => $oldCharacterAutomation->id,
            'character_id' => $character->id,
            'faction_loyalty_npc_id' => $factory->getAssistingFactionLoyaltyNpc()->id,
            'started_at' => now()->subMinute(),
            'completed_at' => null,
        ]);
        $factory->createAutomation();
        $newerCharacterAutomation = $factory->getCharacterAutomation();
        $newerFactionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $character->update(['can_craft' => false]);

        AutomatedFactionLoyalty::dispatch($character->id, $oldCharacterAutomation->id, $oldFactionLoyaltyAutomation->id, 1);

        $this->assertNotNull($oldCharacterAutomation->fresh());
        $this->assertNull($oldFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertNotNull($newerCharacterAutomation->fresh());
        $this->assertNull($newerFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertFalse($character->refresh()->can_craft);
    }

    public function test_failed_cleans_up_only_exact_owned_automation(): void
    {
        Event::fake([UpdateCharacterStatus::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character)->createAutomation();
        $characterAutomation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $character->update(['can_craft' => false]);
        $job = new AutomatedFactionLoyalty($character->id, $characterAutomation->id, $factionLoyaltyAutomation->id, 1);

        $job->failed(new Exception('Job failed.'));

        $this->assertNull($characterAutomation->fresh());
        $this->assertNotNull($factionLoyaltyAutomation->refresh()->completed_at);
        $this->assertTrue($character->refresh()->can_craft);
        $this->assertSame(1, FactionLoyaltyAutomationWarning::where(
            'faction_loyalty_automation_id',
            $factionLoyaltyAutomation->id,
        )->count());
        Event::assertDispatched(UpdateCharacterStatus::class);
    }

    public function test_failed_cleanup_does_not_create_duplicate_warnings(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character)->createAutomation();
        $characterAutomation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $job = new AutomatedFactionLoyalty($character->id, $characterAutomation->id, $factionLoyaltyAutomation->id, 1);

        $job->failed(new Exception('Job failed.'));
        $job->failed(new Exception('Job failed again.'));

        $this->assertSame(1, FactionLoyaltyAutomationWarning::where(
            'faction_loyalty_automation_id',
            $factionLoyaltyAutomation->id,
        )->count());
        $this->assertTrue($character->refresh()->can_craft);
    }

    public function test_failed_does_not_alter_newer_active_automation(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character);
        $staleCharacterAutomation = $this->createCharacterAutomation([
            'character_id' => $character->id,
            'type' => AutomationType::FACTION_LOYALTY->value,
            'started_at' => now()->subMinute(),
            'completed_at' => now()->addHour(),
            'attack_type' => AttackType::ATTACK->value,
        ]);
        $staleFactionLoyaltyAutomation = $this->createFactionLoyaltyAutomation([
            'character_automation_id' => $staleCharacterAutomation->id,
            'character_id' => $character->id,
            'faction_loyalty_npc_id' => $factory->getAssistingFactionLoyaltyNpc()->id,
            'started_at' => now()->subMinute(),
            'completed_at' => null,
        ]);
        $factory->createAutomation();
        $newerCharacterAutomation = $factory->getCharacterAutomation();
        $newerFactionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $character->update(['can_craft' => false]);
        $job = new AutomatedFactionLoyalty($character->id, $staleCharacterAutomation->id, $staleFactionLoyaltyAutomation->id, 1);

        $job->failed(new Exception('Job failed.'));

        $this->assertNotNull($staleCharacterAutomation->fresh());
        $this->assertNull($staleFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertNotNull($newerCharacterAutomation->fresh());
        $this->assertNull($newerFactionLoyaltyAutomation->refresh()->completed_at);
        $this->assertFalse($character->refresh()->can_craft);
    }

    public function test_failed_does_not_reactivate_character_when_automation_already_expired(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $characterAutomation = $factory->getCharacterAutomation();
        $characterAutomation->update(['completed_at' => now()->subMinute()]);
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $character->update(['can_craft' => false]);

        $job = new AutomatedFactionLoyalty($character->id, $characterAutomation->id, $factionLoyaltyAutomation->id, 1);

        $job->failed(new Exception('Job failed.'));

        $this->assertNull(CharacterAutomation::find($characterAutomation->id));
        $this->assertNotNull($factionLoyaltyAutomation->fresh()->completed_at);
        $this->assertFalse($character->refresh()->can_craft);
    }

    public function test_handle_bails_when_character_is_missing(): void
    {
        Event::fake([AutomationLogUpdate::class, UpdateCharacterStatus::class]);

        AutomatedFactionLoyalty::dispatch(999999, 1, 1, 3);

        Event::assertNotDispatched(AutomationLogUpdate::class);
        Event::assertNotDispatched(UpdateCharacterStatus::class);
        $this->assertSame(0, CharacterAutomation::count());
        $this->assertSame(0, FactionLoyaltyAutomation::count());
    }

    public function test_handle_ends_automation_when_every_npc_task_is_complete(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation()->completeAllNpcTasks();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNull(CharacterAutomation::find($automation->id));
        $this->assertNotNull($factionLoyaltyAutomation->fresh()->completed_at);
    }

    public function test_handle_broadcasts_log_update_when_character_is_logged_in(): void
    {
        Event::fake([AutomationLogUpdate::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $session = new Session;
        $session->timestamps = false;
        $session->forceFill([
            'id' => Str::random(40),
            'user_id' => $character->user_id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->timestamp,
        ])->save();
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation()->completeAllNpcTasks();

        AutomatedFactionLoyalty::dispatch($character->id, $factory->getCharacterAutomation()->id, $factory->getFactionLoyaltyAutomation()->id, 3);

        Event::assertDispatched(AutomationLogUpdate::class);
    }

    public function test_handle_continues_automation_and_clears_the_failed_crafting_item_when_the_target_item_is_crafted(): void
    {
        config(['queue.connections.long_running.driver' => 'null']);

        $character = (new CharacterFactory)->createBaseCharacter()->assignSkill($this->createGameSkill(['name' => 'Weapon Crafting', 'type' => SkillTypeValue::CRAFTING->value]))->givePlayerLocation()->getCharacter();
        $character->update(['gold' => 1000]);
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $item = collect($factory->getCraftingItemsForNpc($npc))->firstWhere('crafting_type', 'weapon');
        $item->update(['skill_level_trivial' => 0]);
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => ($task['item_id'] ?? null) === $item->id ? $task : array_merge($task, ['current_amount' => $task['required_amount']]),
            $taskRecord->fame_tasks,
        )]);
        $factionLoyaltyAutomation->update(['failed_crafting_item_id' => $item->id]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNotNull(CharacterAutomation::find($automation->id));
        $this->assertNull($factionLoyaltyAutomation->fresh()->failed_crafting_item_id);
        $this->assertGreaterThan(0, $npc->refresh()->current_fame + $npc->current_level);
    }

    public function test_handle_continues_automation_and_sets_failed_crafting_item_when_started_below_target_level(): void
    {
        config(['queue.connections.long_running.driver' => 'null']);

        $character = (new CharacterFactory)->createBaseCharacter()->assignSkill($this->createGameSkill(['name' => 'Weapon Crafting', 'type' => SkillTypeValue::CRAFTING->value]))->givePlayerLocation()->getCharacter();
        $character->update(['gold' => 1000]);
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $item = collect($factory->getCraftingItemsForNpc($npc))->firstWhere('crafting_type', 'weapon');
        $item->update(['skill_level_required' => 900]);
        foreach ($factory->getTrainingItemsForMap($character->map->gameMap) as $trainingItem) {
            $trainingItem->update(['skill_level_trivial' => 0]);
        }
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => ($task['item_id'] ?? null) === $item->id ? $task : array_merge($task, ['current_amount' => $task['required_amount']]),
            $taskRecord->fame_tasks,
        )]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNotNull(CharacterAutomation::find($automation->id));
        $this->assertSame($item->id, $factionLoyaltyAutomation->fresh()->failed_crafting_item_id);
    }

    public function test_handle_continues_automation_when_every_craft_roll_fails(): void
    {
        config(['queue.connections.long_running.driver' => 'null']);

        $rollCount = 0;
        $skillCheckService = Mockery::mock(SkillCheckService::class, [resolve(RandomNumberGenerator::class), resolve(SkillBonusService::class)])
            ->makePartial()
            ->shouldAllowMockingProtectedMethods();
        $skillCheckService->shouldReceive('rollD400')->andReturnUsing(function () use (&$rollCount): int {
            $rollCount++;

            return $rollCount % 2 === 1 ? 1 : 400;
        });
        $this->instance(SkillCheckService::class, $skillCheckService);

        $character = (new CharacterFactory)->createBaseCharacter()->assignSkill($this->createGameSkill(['name' => 'Weapon Crafting', 'type' => SkillTypeValue::CRAFTING->value]))->givePlayerLocation()->getCharacter();
        $character->update(['gold' => 1_000_000]);
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $item = collect($factory->getCraftingItemsForNpc($npc))->firstWhere('crafting_type', 'weapon');
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => ($task['item_id'] ?? null) === $item->id ? $task : array_merge($task, ['current_amount' => $task['required_amount']]),
            $taskRecord->fame_tasks,
        )]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNotNull(CharacterAutomation::find($automation->id));
        $this->assertFalse($character->refresh()->inventory->slots->contains('item_id', $item->id));
        $this->assertLessThan(1_000_000, $character->gold);
        $this->assertGreaterThanOrEqual(2, $rollCount);
    }

    public function test_handle_switches_to_the_failed_bounty_fight_when_there_is_not_enough_gold_to_craft(): void
    {
        config(['queue.connections.long_running.driver' => 'null']);
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->assignSkill($this->createGameSkill(['name' => 'Weapon Crafting', 'type' => SkillTypeValue::CRAFTING->value]))->givePlayerLocation()->attackDataManagement()
            ->setUpDeterministicAttackData()->setWeaponDamage(100)->getCharacter();
        $character->update(['gold' => 0]);
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $item = collect($factory->getCraftingItemsForNpc($npc))->firstWhere('crafting_type', 'weapon');
        $monster = $factory->getBountyMonstersForNpc($npc)[0];
        $monster->update(['agi' => 0, 'dodge' => 0, 'health_range' => '1-1', 'ambush_chance' => 0, 'ambush_resistance' => 1]);
        $factionLoyaltyAutomation->update(['failed_bounty_monster_id' => $monster->id, 'failed_crafting_item_id' => $item->id]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNotNull(CharacterAutomation::find($automation->id));
        $this->assertNull($factionLoyaltyAutomation->fresh()->failed_bounty_monster_id);
        Queue::assertPushed(ProcessCharacterBattleRewardQueue::class);
    }

    public function test_handle_ends_automation_with_a_warning_when_there_is_not_enough_gold_and_no_bounty_left(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->assignSkill($this->createGameSkill(['name' => 'Weapon Crafting', 'type' => SkillTypeValue::CRAFTING->value]))->givePlayerLocation()->getCharacter();
        $character->update(['gold' => 0]);
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => $task['type'] === 'bounty' ? array_merge($task, ['current_amount' => $task['required_amount']]) : $task,
            $taskRecord->fame_tasks,
        )]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNull(CharacterAutomation::find($automation->id));
        $this->assertSame(1, FactionLoyaltyAutomationWarning::where('faction_loyalty_automation_id', $factionLoyaltyAutomation->id)->where('type', AutomatedCraftingResultType::NOT_ENOUGH_GOLD->value)->count());
    }

    public function test_handle_ends_automation_when_crafting_has_no_training_item_below_the_target_level(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->assignSkill($this->createGameSkill(['name' => 'Weapon Crafting', 'type' => SkillTypeValue::CRAFTING->value]))->givePlayerLocation()->getCharacter();
        $character->update(['gold' => 1000]);
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $item = collect($factory->getCraftingItemsForNpc($npc))->firstWhere('crafting_type', 'weapon');
        $item->update(['skill_level_required' => 900]);
        foreach ($factory->getTrainingItemsForMap($character->map->gameMap) as $trainingItem) {
            $trainingItem->update(['can_craft' => false]);
        }
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => ($task['item_id'] ?? null) === $item->id ? $task : array_merge($task, ['current_amount' => $task['required_amount']]),
            $taskRecord->fame_tasks,
        )]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNull(CharacterAutomation::find($automation->id));
    }

    public function test_handle_continues_automation_after_killing_the_bounty_target(): void
    {
        config(['queue.connections.long_running.driver' => 'null']);
        Queue::fake([ProcessCharacterBattleRewardQueue::class]);

        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->attackDataManagement()
            ->setUpDeterministicAttackData()->setWeaponDamage(100)->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $monster = $factory->getBountyMonstersForNpc($npc)[0];
        $monster->update(['agi' => 0, 'dodge' => 0, 'health_range' => '1-1', 'ambush_chance' => 0, 'ambush_resistance' => 1]);
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => ($task['monster_id'] ?? null) === $monster->id ? $task : array_merge($task, ['current_amount' => $task['required_amount']]),
            $taskRecord->fame_tasks,
        )]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNotNull(CharacterAutomation::find($automation->id));
        Queue::assertPushed(ProcessCharacterBattleRewardQueue::class);
    }

    public function test_handle_ends_automation_with_a_warning_when_the_bounty_kills_the_character_and_no_recovery_monster_exists(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->attackDataManagement()
            ->setUpDeterministicAttackData()->setWeaponDamage(0)->getCharacter();
        $factory = (new FactionLoyaltyFactory)->setUp($character, 1, 1)->createAutomation();
        $automation = $factory->getCharacterAutomation();
        $factionLoyaltyAutomation = $factory->getFactionLoyaltyAutomation();
        $npc = $factory->getAssistingFactionLoyaltyNpc();
        $monster = $factory->getBountyMonstersForNpc($npc)[0];
        $monster->update([
            'health_range' => '1000000-1000000',
            'attack_range' => '1000000-1000000',
            'accuracy' => 1,
            'ambush_chance' => 0,
            'ambush_resistance' => 1,
        ]);
        foreach ($factory->getTrainingMonstersForMap($character->map->gameMap) as $trainingMonster) {
            $trainingMonster->delete();
        }
        $taskRecord = $npc->factionLoyaltyNpcTasks;
        $taskRecord->update(['fame_tasks' => array_map(
            fn (array $task): array => ($task['monster_id'] ?? null) === $monster->id ? $task : array_merge($task, ['current_amount' => $task['required_amount']]),
            $taskRecord->fame_tasks,
        )]);

        AutomatedFactionLoyalty::dispatch($character->id, $automation->id, $factionLoyaltyAutomation->id, 3);

        $this->assertNull(CharacterAutomation::find($automation->id));
        $this->assertSame(1, FactionLoyaltyAutomationWarning::where('faction_loyalty_automation_id', $factionLoyaltyAutomation->id)->where('type', AutomatedFightResultType::NO_TRAINING_MONSTER_FOUND->value)->count());
    }
}
