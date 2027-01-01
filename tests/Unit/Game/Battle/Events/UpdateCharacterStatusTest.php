<?php

namespace Tests\Unit\Game\Battle\Events;

use App\Flare\Models\Character;
use App\Game\Automation\Values\AutomationType;
use App\Game\Battle\Events\UpdateCharacterStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateCharacterAutomation;
use Tests\Traits\CreateDelveExploration;

class UpdateCharacterStatusTest extends TestCase
{
    use CreateCharacterAutomation, CreateDelveExploration, RefreshDatabase;

    private ?Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)
            ->createBaseCharacter()
            ->givePlayerLocation()
            ->getCharacter();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        $this->character = null;

        parent::tearDown();
    }

    public function test_can_attack_again_at_uses_the_precise_cooldown_override(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-01 12:00:00'));

        $this->character->update([
            'can_attack' => false,
            'can_attack_again_at' => now()->addSeconds(10),
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh(), attackCooldownSecondsOverride: 7.2);

        $this->assertSame(7.2, $event->characterStatuses['can_attack_again_at']);
    }

    public function test_can_attack_again_at_ignores_the_override_once_the_cooldown_is_cleared(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-01 12:00:00'));

        $this->character->update([
            'can_attack' => true,
            'can_attack_again_at' => null,
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh(), attackCooldownSecondsOverride: 7.2);

        $this->assertSame(0.0, $event->characterStatuses['can_attack_again_at']);
    }

    public function test_can_attack_again_at_resolves_to_zero_when_no_cooldown_is_set(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-01 12:00:00'));

        $this->character->update([
            'can_attack' => true,
            'can_attack_again_at' => null,
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame(0.0, $event->characterStatuses['can_attack_again_at']);
    }

    public function test_can_attack_again_at_never_reports_a_negative_duration(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-01 12:00:00'));

        $this->character->update([
            'is_dead' => true,
            'can_attack' => false,
            'can_attack_again_at' => now()->subSeconds(2),
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame(0.0, $event->characterStatuses['can_attack_again_at']);
    }

    public function test_active_automation_reports_the_newest_active_automation_when_multiple_exist(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::EXPLORING->value,
            'started_at' => now()->subMinutes(10),
            'completed_at' => now()->addHour(),
        ]);

        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::DELVE->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame('Delve', $event->characterStatuses['active_automation']['name']);
    }

    public function test_a_running_faction_loyalty_automation_is_named_in_the_status(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::FACTION_LOYALTY->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame('Faction Loyalty', $event->characterStatuses['active_automation']['name']);
    }

    public function test_a_running_delve_marks_delve_as_running_and_visible(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::DELVE->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame(
            ['is_delve_running' => true, 'is_delve_visible' => true],
            ['is_delve_running' => $event->characterStatuses['is_delve_running'], 'is_delve_visible' => $event->characterStatuses['is_delve_visible']],
        );
    }

    public function test_a_finished_delve_is_not_running_and_is_hidden_without_a_delve_exploration(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::DELVE->value,
            'started_at' => now()->subHours(2),
            'completed_at' => now()->subHour(),
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame(
            ['is_delve_running' => false, 'is_delve_visible' => false],
            ['is_delve_running' => $event->characterStatuses['is_delve_running'], 'is_delve_visible' => $event->characterStatuses['is_delve_visible']],
        );
    }

    public function test_a_completed_undismissed_delve_exploration_keeps_the_delve_panel_visible(): void
    {
        $this->createDelveExploration([
            'character_id' => $this->character->id,
            'completed_at' => now(),
            'panel_dismissed_at' => null,
        ]);

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertTrue($event->characterStatuses['is_delve_visible']);
    }

    public function test_the_status_carries_the_automation_restrictions_of_an_exploring_character(): void
    {
        $this->createCharacterAutomation([
            'character_id' => $this->character->id,
            'type' => AutomationType::EXPLORING->value,
            'started_at' => now(),
            'completed_at' => now()->addHour(),
        ]);
        $message = 'You cannot do that while Exploration automation is running. Cancel it first.';

        $event = new UpdateCharacterStatus($this->character->refresh());

        $this->assertSame([
            'teleport' => $message,
            'set_sail' => $message,
            'traverse' => $message,
            'class_ranks' => $message,
            'player_skills' => $message,
        ], $event->characterStatuses['automation_restrictions']);
    }
}
