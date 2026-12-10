<?php

namespace Tests\Unit\Game\Events\Services;

use App\Flare\Models\GlobalEventGoal;
use App\Flare\Models\GlobalEventKill;
use App\Game\Core\Events\GameProgressionChanged;
use App\Game\Core\Items\Values\ItemSpecialtyType;
use App\Game\Events\Services\EventGoalsService;
use App\Game\Events\Services\GlobalEventGoalEligibilityService;
use App\Game\Events\Services\GlobalEventGoalProgressionService;
use App\Game\Events\Values\EventType;
use App\Game\Events\Values\GlobalEventSteps;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateEvent;
use Tests\Traits\CreateGlobalEventGoal;

class GlobalEventGoalProgressionServiceTest extends TestCase
{
    use CreateEvent, CreateGlobalEventGoal, RefreshDatabase;

    public function test_progressing_delusional_creates_next_goal_with_same_event_id_and_leaves_winter_goal_unchanged(): void
    {
        $delusionalEvent = $this->createEvent([
            'type' => EventType::DELUSIONAL_MEMORIES_EVENT,
            'event_goal_steps' => [GlobalEventSteps::BATTLE, GlobalEventSteps::CRAFT, GlobalEventSteps::ENCHANT],
            'current_event_goal_step' => GlobalEventSteps::BATTLE,
        ]);

        $delusionalGoal = $this->createGlobalEventGoal([
            'event_type' => EventType::DELUSIONAL_MEMORIES_EVENT,
            'event_id' => $delusionalEvent->id,
            'max_kills' => 10,
            'item_specialty_type_reward' => ItemSpecialtyType::DELUSIONAL_SILVER->value,
        ]);

        $winterEvent = $this->createEvent(['type' => EventType::WINTER_EVENT]);

        $winterGoal = $this->createGlobalEventGoal([
            'event_type' => EventType::WINTER_EVENT,
            'event_id' => $winterEvent->id,
            'max_kills' => 500,
            'item_specialty_type_reward' => ItemSpecialtyType::CORRUPTED_ICE->value,
        ]);

        $character = (new CharacterFactory)->createBaseCharacter()->getCharacter();

        $this->createGlobalEventKill([
            'global_event_goal_id' => $delusionalGoal->id,
            'character_id' => $character->id,
            'kills' => 10,
        ]);

        $this->createGlobalEventParticipation([
            'global_event_goal_id' => $delusionalGoal->id,
            'character_id' => $character->id,
            'current_kills' => 10,
        ]);

        resolve(GlobalEventGoalProgressionService::class)->advanceIfCurrentGoalComplete($delusionalGoal);

        $newGoal = GlobalEventGoal::where('event_type', EventType::DELUSIONAL_MEMORIES_EVENT)->first();

        $this->assertNotNull($newGoal);
        $this->assertEquals($delusionalEvent->id, $newGoal->event_id);
        $this->assertEquals(0, GlobalEventGoal::where('id', $delusionalGoal->id)->count());

        $this->assertEquals(500, $winterGoal->fresh()->max_kills);
        $this->assertEquals($winterEvent->id, $winterGoal->fresh()->event_id);
    }

    public function test_advancing_a_goal_to_its_next_step_reports_a_game_wide_change_after_the_old_goal_is_removed(): void
    {
        $event = $this->createEvent([
            'type' => EventType::DELUSIONAL_MEMORIES_EVENT,
            'event_goal_steps' => [GlobalEventSteps::BATTLE, GlobalEventSteps::CRAFT, GlobalEventSteps::ENCHANT],
            'current_event_goal_step' => GlobalEventSteps::BATTLE,
        ]);
        $goal = $this->createGlobalEventGoal([
            'event_type' => EventType::DELUSIONAL_MEMORIES_EVENT,
            'event_id' => $event->id,
            'max_kills' => 10,
            'item_specialty_type_reward' => ItemSpecialtyType::DELUSIONAL_SILVER->value,
        ]);
        $character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        $this->createGlobalEventParticipation(['global_event_goal_id' => $goal->id, 'character_id' => $character->id, 'current_kills' => 10]);

        $oldGoalExistedAtDispatch = [];
        Event::listen(GameProgressionChanged::class, function () use (&$oldGoalExistedAtDispatch, $goal) {
            $oldGoalExistedAtDispatch[] = GlobalEventGoal::where('id', $goal->id)->exists();
        });

        (new GlobalEventGoalProgressionService(new EventGoalsService(new GlobalEventGoalEligibilityService)))->advanceIfCurrentGoalComplete($goal);

        $this->assertSame([false], $oldGoalExistedAtDispatch);
    }

    public function test_restarting_a_completed_goal_reports_a_game_wide_change_after_the_kills_are_cleared(): void
    {
        $event = $this->createEvent(['type' => EventType::WINTER_EVENT]);
        $goal = $this->createGlobalEventGoal([
            'event_type' => EventType::WINTER_EVENT,
            'event_id' => $event->id,
            'max_kills' => 10,
            'item_specialty_type_reward' => ItemSpecialtyType::CORRUPTED_ICE->value,
        ]);
        $character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
        $this->createGlobalEventKill(['global_event_goal_id' => $goal->id, 'character_id' => $character->id, 'kills' => 10]);
        $this->createGlobalEventParticipation(['global_event_goal_id' => $goal->id, 'character_id' => $character->id, 'current_kills' => 10]);

        $killsExistedAtDispatch = [];
        Event::listen(GameProgressionChanged::class, function () use (&$killsExistedAtDispatch, $goal) {
            $killsExistedAtDispatch[] = GlobalEventKill::where('global_event_goal_id', $goal->id)->exists();
        });

        (new GlobalEventGoalProgressionService(new EventGoalsService(new GlobalEventGoalEligibilityService)))->advanceIfCurrentGoalComplete($goal);

        $this->assertSame([false], $killsExistedAtDispatch);
    }

    public function test_advance_if_current_goal_complete_returns_false_when_goal_not_complete(): void
    {
        $event = $this->createEvent(['type' => EventType::WINTER_EVENT]);

        $goal = $this->createGlobalEventGoal([
            'event_type' => EventType::WINTER_EVENT,
            'event_id' => $event->id,
            'max_kills' => 500,
            'item_specialty_type_reward' => ItemSpecialtyType::CORRUPTED_ICE->value,
        ]);

        $result = resolve(GlobalEventGoalProgressionService::class)->advanceIfCurrentGoalComplete($goal);

        $this->assertFalse($result);
    }
}
