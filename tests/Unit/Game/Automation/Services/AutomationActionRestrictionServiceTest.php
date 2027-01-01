<?php

namespace Tests\Unit\Game\Automation\Services;

use App\Game\Automation\Services\AutomationActionRestrictionService;
use App\Game\Automation\Values\AutomationType;
use App\Game\Battle\Events\UpdateCharacterStatus;
use App\Game\Character\CharacterSheet\Transformers\CharacterSheetBaseInfoTransformer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;
use Tests\Traits\CreateBatchCrafting;

class AutomationActionRestrictionServiceTest extends TestCase
{
    use CreateBatchCrafting, RefreshDatabase;

    private ?CharacterFactory $characterFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->characterFactory = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->characterFactory = null;
    }

    public function test_an_idle_character_has_no_automation_restrictions(): void
    {
        $restrictions = resolve(AutomationActionRestrictionService::class)->messagesFor($this->characterFactory->getCharacter());

        $this->assertSame([
            'teleport' => null,
            'set_sail' => null,
            'traverse' => null,
            'class_ranks' => null,
        ], $restrictions);
    }

    public function test_an_exploring_character_cannot_teleport_set_sail_traverse_or_change_class_ranks(): void
    {
        $character = $this->characterFactory->automationManagement()->assignExplorationAutomation()->getCharacter();
        $message = 'You cannot do that while Exploration automation is running. Cancel it first.';

        $restrictions = resolve(AutomationActionRestrictionService::class)->messagesFor($character);

        $this->assertSame([
            'teleport' => $message,
            'set_sail' => $message,
            'traverse' => $message,
            'class_ranks' => $message,
        ], $restrictions);
    }

    public function test_faction_loyalty_automation_blocks_class_ranks_but_not_teleport(): void
    {
        $character = $this->characterFactory->automationManagement()->assignExplorationAutomation([
            'type' => AutomationType::FACTION_LOYALTY->value,
        ])->getCharacter();

        $restrictions = resolve(AutomationActionRestrictionService::class)->messagesFor($character);

        $this->assertNull($restrictions['teleport']);
        $this->assertSame('You cannot do that while Faction Loyalty automation is running. Cancel it first.', $restrictions['class_ranks']);
    }

    public function test_running_batch_crafting_blocks_class_ranks_but_not_teleport(): void
    {
        $character = $this->characterFactory->getCharacter();
        $this->createBatchCrafting(['character_id' => $character->id, 'user_id' => $character->user_id]);

        $restrictions = resolve(AutomationActionRestrictionService::class)->messagesFor($character);

        $this->assertNull($restrictions['teleport']);
        $this->assertSame('You cannot do that while Batch Crafting is running. Cancel it first.', $restrictions['class_ranks']);
    }

    public function test_the_character_status_event_carries_the_automation_restrictions(): void
    {
        $character = $this->characterFactory->automationManagement()->assignExplorationAutomation()->getCharacter();

        $event = new UpdateCharacterStatus($character);

        $this->assertSame(
            resolve(AutomationActionRestrictionService::class)->messagesFor($character),
            $event->characterStatuses['automation_restrictions'],
        );
    }

    public function test_the_character_sheet_carries_the_automation_restrictions(): void
    {
        $character = $this->characterFactory->automationManagement()->assignExplorationAutomation()->getCharacter();

        $sheet = resolve(CharacterSheetBaseInfoTransformer::class)->transform($character);

        $this->assertSame(
            resolve(AutomationActionRestrictionService::class)->messagesFor($character),
            $sheet['automation_restrictions'],
        );
    }
}
