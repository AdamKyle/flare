<?php

namespace Tests\Unit\Game\Skills\Services;

use App\Flare\Models\GameSkill;
use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilder;
use App\Game\Character\Builders\AttackBuilders\Services\BuildCharacterAttackTypes;
use App\Game\Skills\Events\SkillLeveledUpServerMessageEvent;
use App\Game\Skills\Services\SkillBonusService;
use App\Game\Skills\Services\SkillService;
use App\Game\Skills\Values\SkillTypeValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterBoon;
use Tests\Traits\CreateClass;
use Tests\Traits\CreateEvent;
use Tests\Traits\CreateGameSkill;
use Tests\Traits\CreateItem;

class SkillServiceTest extends TestCase
{
    use CreateCharacterBoon, CreateClass, CreateEvent, CreateGameSkill, CreateItem, RefreshDatabase;

    private ?CharacterFactory $character;

    private ?SkillService $skillService;

    private ?GameSkill $skill;

    protected function setUp(): void
    {
        $this->useMockForAttackDataCache = false;

        parent::setUp();

        $this->skill = $this->createGameSkill([
            'name' => 'skill',
            'type' => SkillTypeValue::TRAINING->value,
            'can_train' => true,
        ]);

        $this->character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->assignSkill(
            $this->skill
        );

        $this->skillService = resolve(SkillService::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
        $this->skill = null;
        $this->skillService = null;
    }

    public function test_get_skills()
    {
        $this->assertNotEmpty($this->skillService->getSkills($this->character->getCharacter(), [
            $this->skill->id,
        ]));
    }

    public function test_get_specific_skill()
    {
        $this->assertNotEmpty($this->skillService->getSkill($this->character->getCharacter()->skills->first()));
    }

    public function test_fail_to_train_skill_that_doesnt_exist()
    {
        $character = $this->character->getCharacter();

        $result = $this->skillService->trainSkill($character, 1, 10);

        $this->assertEquals(422, $result['status']);
        $this->assertEquals('Invalid Input.', $result['message']);
    }

    public function test_train_skill()
    {
        $character = $this->character->getCharacter();
        $skillToTrain = $character->skills->first();

        $result = $this->skillService->trainSkill($character, $skillToTrain->id, .10);

        $skillToTrain = $skillToTrain->refresh();

        $this->assertEquals(0.10, $skillToTrain->xp_towards);
        $this->assertTrue($skillToTrain->currently_training);

        $this->assertEquals(200, $result['status']);
        $this->assertEquals('You are now training: '.$skillToTrain->name, $result['message']);

        $skills = $this->skillService->getSkills(
            $character->refresh(),
            [$skillToTrain->game_skill_id]
        );

        $this->assertTrue($skills[0]['is_training']);
        $this->assertEquals(0.10, $skills[0]['xp_towards']);
    }

    public function test_switch_training_skills()
    {
        $secondarySkill = $this->createGameSkill([
            'name' => 'skill',
            'type' => SkillTypeValue::TRAINING->value,
            'can_train' => true,
        ]);

        $character = $this->character->assignSkill($secondarySkill, 1, false, [
            'currently_training' => true,
            'skill_bonus' => 0.25,
        ])->getCharacter();

        $skillToTrain = $character->skills->first();
        $secondarySkillTraining = $character->skills->where('game_skill_id', $secondarySkill->id)->first();

        $result = $this->skillService->trainSkill($character, $skillToTrain->id, .10);

        $skillToTrain = $skillToTrain->refresh();
        $secondarySkillTraining = $secondarySkillTraining->refresh();

        $this->assertEquals(0.10, $skillToTrain->xp_towards);
        $this->assertTrue($skillToTrain->currently_training);

        $this->assertEquals(0.0, $secondarySkillTraining->xp_towards);
        $this->assertFalse($secondarySkillTraining->currently_training);

        $this->assertEquals(200, $result['status']);
        $this->assertEquals('You are now training: '.$skillToTrain->name, $result['message']);

        $skills = $this->skillService->getSkills(
            $character->refresh(),
            [$skillToTrain->game_skill_id, $secondarySkill->id]
        );
        $trainingSkill = collect($skills)->firstWhere('id', $skillToTrain->id);

        $this->assertTrue($trainingSkill['is_training']);
        $this->assertEquals(0.10, $trainingSkill['xp_towards']);
    }

    public function test_do_not_assign_xp_to_a_skill_that_doesnt_exist()
    {
        $character = $this->character->getCharacter();

        $this->skillService->setSkillInTraining($character)->assignXPToTrainingSkill($character, 10);

        $skill = $character->refresh()->skills->first();

        $this->assertNotEquals(10, $skill->xp);
    }

    public function test_do_not_assign_xp_to_max_level_skill()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->first();

        $skill->update([
            'level' => $skill->baseSkill->max_level,
            'currently_training' => true,
        ]);

        $this->skillService->setSkillInTraining($character)->assignXPToTrainingSkill($character->refresh(), 10);

        $skill = $skill->refresh();

        $this->assertNotEquals(10, $skill->xp);
    }

    public function test_assign_xp_to_skill()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->first();

        $skill->update([
            'currently_training' => true,
            'xp_towards' => 0.10,
        ]);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->assignXPToTrainingSkill($character, 10);

        $skill = $character->refresh()->skills->where('currently_training', true)->first();

        $this->assertGreaterThan(10, $skill->xp);
    }

    public function test_level_skill()
    {
        Event::fake([SkillLeveledUpServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $skill = $character->skills->first();

        $skill->update([
            'currently_training' => true,
            'xp_towards' => 0.10,
        ]);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->assignXPToTrainingSkill($character, 1500);

        $skill = $character->refresh()->skills->first();

        $this->assertGreaterThan(2, $skill->level);

        Event::assertDispatched(SkillLeveledUpServerMessageEvent::class);
    }

    public function test_train_skill_refuses_a_max_level_skill_and_stops_its_training()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update(['level' => $skill->baseSkill->max_level, 'xp' => 5, 'currently_training' => true, 'xp_towards' => 0.10]);

        $result = $this->skillService->trainSkill($character->refresh(), $skill->id, 0.10);

        $skill = $skill->refresh();

        $this->assertSame('This skill is already at max level.', $result['message']);
        $this->assertFalse($skill->currently_training);
        $this->assertSame(0, $skill->xp);
        $this->assertSame(0.0, $skill->xp_towards);
    }

    public function test_give_xp_to_a_max_level_training_skill_stops_its_training()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update(['level' => $skill->baseSkill->max_level, 'xp' => 5, 'currently_training' => true, 'xp_towards' => 0.10]);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->giveXpToTrainingSkill($character, 50);

        $skill = $skill->refresh();

        $this->assertSame($skill->baseSkill->max_level, $skill->level);
        $this->assertFalse($skill->currently_training);
        $this->assertSame(0, $skill->xp);
    }

    public function test_xp_for_a_max_level_training_skill_is_zero_and_stops_its_training()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update(['level' => $skill->baseSkill->max_level, 'xp' => 5, 'currently_training' => true, 'xp_towards' => 0.10]);

        $character = $character->refresh();

        $xp = $this->skillService->setSkillInTraining($character)->getXpForSkillIntraining($character, 50);

        $skill = $skill->refresh();

        $this->assertSame(0, $xp);
        $this->assertFalse($skill->currently_training);
        $this->assertSame(0, $skill->xp);
        $this->assertSame($skill->baseSkill->max_level, $skill->level);
    }

    public function test_training_reduction_for_a_max_level_skill_keeps_the_xp_and_stops_its_training()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update(['level' => $skill->baseSkill->max_level, 'xp' => 5, 'currently_training' => true, 'xp_towards' => 0.10]);

        $character = $character->refresh();

        $xp = $this->skillService->setSkillInTraining($character)->getCharacterXpWithSkillTrainingReduction($character, 50);

        $skill = $skill->refresh();

        $this->assertSame(50, $xp);
        $this->assertFalse($skill->currently_training);
        $this->assertSame(0, $skill->xp);
        $this->assertSame($skill->baseSkill->max_level, $skill->level);
    }

    public function test_crafting_xp_that_reaches_max_level_returns_only_the_xp_kept()
    {
        $craftingSkill = $this->createGameSkill([
            'type' => SkillTypeValue::CRAFTING->value,
            'name' => 'Weapon Crafting',
            'max_level' => 400,
            'can_train' => false,
        ]);

        $character = $this->character->assignSkill($craftingSkill, 399, false, [
            'xp' => 0,
            'xp_max' => 10,
        ])->getCharacter();
        $skill = $character->skills->where('game_skill_id', $craftingSkill->id)->first();

        $xpGained = $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

        $skill = $skill->refresh();

        $this->assertSame(10, $xpGained);
        $this->assertSame(400, $skill->level);
        $this->assertSame(0, $skill->xp);
    }

    public function test_training_xp_without_a_level_up_queues_no_attack_data_rebuild()
    {
        Queue::fake([CharacterAttackTypesCacheBuilder::class]);

        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update([
            'currently_training' => true,
            'level' => 1,
            'xp' => 0,
            'xp_max' => 10,
        ]);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->giveXpToTrainingSkill($character, 5);

        $skill = $skill->refresh();

        $this->assertSame(1, $skill->level);
        $this->assertSame(5, $skill->xp);
        Queue::assertNotPushed(CharacterAttackTypesCacheBuilder::class);
    }

    public function test_training_xp_that_levels_leaves_attack_data_equal_to_a_fresh_build()
    {
        $this->skill->update(['base_damage_mod_bonus_per_level' => 0.10]);

        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update([
            'currently_training' => true,
            'level' => 1,
            'xp' => 0,
            'xp_max' => 10,
        ]);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->giveXpToTrainingSkill($character, 35);

        $skill = $skill->refresh();
        $attackData = Cache::get('character-attack-data-'.$character->id);

        $this->assertSame(3, $skill->level);
        $this->assertSame(5, $skill->xp);
        $this->assertEquals(resolve(BuildCharacterAttackTypes::class)->buildCache($character->refresh()), $attackData);
    }

    public function test_reward_skill_xp_that_levels_twice_queues_one_attack_data_rebuild()
    {
        Queue::fake([CharacterAttackTypesCacheBuilder::class]);

        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update([
            'currently_training' => true,
            'xp_towards' => 0.10,
            'level' => 1,
            'xp' => 0,
            'xp_max' => 10,
        ]);

        Cache::forget('character-attack-data-'.$character->id);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->giveXpToTrainingSkill($character, 35);

        $skill = $skill->refresh();

        $this->assertSame(3, $skill->level);
        $this->assertSame(5, $skill->xp);
        $this->assertFalse(Cache::has('character-attack-data-'.$character->id));
        Queue::assertPushed(CharacterAttackTypesCacheBuilder::class, 1);
    }

    public function test_kill_skill_xp_that_levels_queues_one_attack_data_rebuild()
    {
        Queue::fake([CharacterAttackTypesCacheBuilder::class]);

        $character = $this->character->getCharacter();

        $skill = $character->skills->firstWhere('game_skill_id', $this->skill->id);

        $skill->update([
            'currently_training' => true,
            'xp_towards' => 0.0,
            'level' => 1,
            'xp' => 0,
            'xp_max' => 10,
        ]);

        Cache::forget('character-attack-data-'.$character->id);

        $character = $character->refresh();

        $this->skillService->setSkillInTraining($character)->assignXPToTrainingSkill($character, 10);

        $this->assertGreaterThan(1, $skill->refresh()->level);
        $this->assertFalse(Cache::has('character-attack-data-'.$character->id));
        Queue::assertPushed(CharacterAttackTypesCacheBuilder::class, 1);
    }

    public function test_level_skill_where_skill_bonus_will_not_go_above_one()
    {
        Event::fake([SkillLeveledUpServerMessageEvent::class]);

        $character = $this->character->getCharacter();

        $skill = $character->skills->first();

        $skill->update([
            'currently_training' => true,
            'xp_towards' => 0.10,
            'level' => $skill->baseSkill->max_level - 1,
        ]);

        $this->skillService->setSkillInTraining($character)->assignXPToTrainingSkill($character->refresh(), 1500);

        $skill = $character->refresh()->skills->first();

        $this->assertEquals($skill->baseSkill->max_level, $skill->level);
        $this->assertFalse($skill->currently_training);
        $this->assertSame(0, $skill->xp);
        $this->assertEquals(1, resolve(SkillBonusService::class)->skillBonus($skill));

        Event::assertDispatched(SkillLeveledUpServerMessageEvent::class);
    }

    public function test_craft_skill_does_not_get_xp_because_its_max_level()
    {
        $craftingSkill = $this->createGameSkill([
            'type' => SkillTypeValue::CRAFTING->value,
            'name' => 'Weapon Crafting',
        ]);

        $character = $this->character->assignSkill($craftingSkill, 400)->getCharacter();
        $skill = $character->skills->where('game_skill_id', $craftingSkill->id)->first();

        $xpGained = $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

        $this->assertEquals(0, $skill->refresh()->xp);
        $this->assertSame(0, $xpGained);
    }

    public function test_assign_xp_to_regular_skill_and_level_it_up()
    {
        $craftingSkill = $this->createGameSkill([
            'type' => SkillTypeValue::TRAINING->value,
            'name' => 'Accuracy',
        ]);

        $character = $this->character->assignSkill($craftingSkill, 1, false, [
            'xp' => 999,
        ])->getCharacter();
        $skill = $character->skills->where('game_skill_id', $craftingSkill->id)->first();

        $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

        $this->assertGreaterThan(1, $skill->refresh()->level);
    }

    public function test_assign_xp_to_crafting_skill_returns_the_factual_xp_gained(): void
    {
        $craftingSkill = $this->createGameSkill([
            'type' => SkillTypeValue::CRAFTING->value,
            'name' => 'Weapon Crafting',
            'max_level' => 400,
        ]);

        $character = $this->character->assignSkill($craftingSkill, 10, false, [
            'xp' => 0,
        ])->getCharacter();
        $skill = $character->skills->where('game_skill_id', $craftingSkill->id)->first();

        $xpGained = $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

        $this->assertGreaterThan(0, $xpGained);
        $this->assertSame($xpGained, $skill->refresh()->xp);
    }

    public function test_assign_xp_to_regular_skill_and_do_not_level_it_up_when_maxed()
    {
        $craftingSkill = $this->createGameSkill([
            'type' => SkillTypeValue::TRAINING->value,
            'name' => 'Accuracy',
            'max_level' => 400,
        ]);

        $character = $this->character->assignSkill($craftingSkill, 400, false, [
            'xp' => 999,
        ])->getCharacter();
        $skill = $character->skills->where('game_skill_id', $craftingSkill->id)->first();

        $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

        $this->assertEquals(400, $skill->refresh()->level);
        $this->assertEquals(0, $skill->refresh()->xp);
    }

    public function test_assign_xp_to_regular_skill_and_do_not_level_it_beyond_level400()
    {
        $craftingSkill = $this->createGameSkill([
            'type' => SkillTypeValue::TRAINING->value,
            'name' => 'Accuracy',
            'max_level' => 400,
        ]);

        $character = $this->character->assignSkill($craftingSkill, 399, false, [
            'xp' => 999,
        ])->getCharacter();
        $skill = $character->skills->where('game_skill_id', $craftingSkill->id)->first();

        $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

        $this->assertEquals(400, $skill->refresh()->level);
        $this->assertEquals(0, $skill->refresh()->xp);
    }

    public function test_get_character_xp_with_skill_training_reduction_returns_the_xp_unchanged_for_zero_training_percentage()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->first();
        $skill->update(['currently_training' => true, 'xp_towards' => 0.0]);

        $character = $character->refresh();

        $result = $this->skillService->setSkillInTraining($character)->getCharacterXpWithSkillTrainingReduction($character, 100);

        $this->assertSame(100, $result);
    }

    public function test_get_character_xp_with_skill_training_reduction_truncates_a_fractional_result()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->first();
        $skill->update(['currently_training' => true, 'xp_towards' => 0.5]);

        $character = $character->refresh();

        $result = $this->skillService->setSkillInTraining($character)->getCharacterXpWithSkillTrainingReduction($character, 101);

        $this->assertSame(50, $result);
        $this->assertIsInt($result);
    }

    public function test_get_skill_uses_clamped_level_when_skill_is_above_max_level()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->first();

        $skill->baseSkill->update([
            'skill_bonus_per_level' => 0.1,
            'max_level' => 5,
        ]);

        $skill->update([
            'level' => 10,
            'skill_bonus' => 0.0,
        ]);

        $result = $this->skillService->getSkill($skill->refresh());

        $this->assertSame(1.0, $result['skill_bonus']);
    }

    public function test_get_skill_stacks_boon_skill_bonus_by_amount_used()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->where('game_skill_id', $this->skill->id)->first();

        $skill->baseSkill->update([
            'skill_bonus_per_level' => 0.10,
            'max_level' => 10,
        ]);

        $skill->update([
            'level' => 1,
            'skill_bonus' => 0.0,
        ]);

        $boon = $this->createItem([
            'name' => 'Stacked Skill Bonus Boon',
            'increase_skill_bonus_by' => 0.15,
            'can_stack' => true,
        ]);

        $this->createCharacterBoon([
            'character_id' => $character->id,
            'item_id' => $boon->id,
            'started' => now(),
            'complete' => now()->addMinutes(120),
            'last_for_minutes' => 120,
            'amount_used' => 4,
        ]);

        $result = $this->skillService->getSkill($skill->refresh());

        $this->assertEqualsWithDelta(0.60, $result['skill_bonus'], 0.00001);
    }

    public function test_get_skill_stacks_boon_skill_training_bonus_by_amount_used()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->where('game_skill_id', $this->skill->id)->first();

        $boon = $this->createItem([
            'name' => 'Stacked Skill Training Boon',
            'increase_skill_training_bonus_by' => 0.15,
            'can_stack' => true,
        ]);

        $this->createCharacterBoon([
            'character_id' => $character->id,
            'item_id' => $boon->id,
            'started' => now(),
            'complete' => now()->addMinutes(120),
            'last_for_minutes' => 120,
            'amount_used' => 4,
        ]);

        $result = $this->skillService->getSkill($skill->refresh());

        $this->assertEqualsWithDelta(0.60, $result['skill_xp_bonus'], 0.00001);
    }

    public function test_get_skill_stacks_boon_base_damage_mod_by_amount_used()
    {
        $character = $this->character->getCharacter();

        $skill = $character->skills->where('game_skill_id', $this->skill->id)->first();

        $skill->baseSkill->update([
            'base_damage_mod_bonus_per_level' => 0.10,
        ]);

        $skill->update([
            'level' => 1,
        ]);

        $boon = $this->createItem([
            'name' => 'Stacked Base Damage Boon',
            'base_damage_mod_bonus' => 0.15,
            'can_stack' => true,
        ]);

        $this->createCharacterBoon([
            'character_id' => $character->id,
            'item_id' => $boon->id,
            'started' => now(),
            'complete' => now()->addMinutes(120),
            'last_for_minutes' => 120,
            'amount_used' => 4,
        ]);

        $result = $this->skillService->getSkill($skill->refresh());

        $this->assertEqualsWithDelta(0.70, $result['base_damage_mod'], 0.00001);
    }
}
