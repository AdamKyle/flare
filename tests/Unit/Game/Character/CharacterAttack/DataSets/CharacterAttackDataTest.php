<?php

namespace Tests\Unit\Game\Character\CharacterAttack\DataSets;

use App\Flare\Models\Character;
use App\Game\Character\Builders\InformationBuilders\CharacterStatBuilder;
use App\Game\Character\CharacterAttack\DataSets\CharacterAttackData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Setup\Character\CharacterFactory;
use Tests\Setup\Character\InventoryManagement;
use Tests\TestCase;
use Tests\Traits\CreateItem;
use Tests\Traits\CreateItemAffix;

class CharacterAttackDataTest extends TestCase
{
    use CreateItem, CreateItemAffix, RefreshDatabase;

    private ?Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->character = (new CharacterFactory)->createBaseCharacter()->getCharacter();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->character = null;
    }

    public function test_fetch_attack_types_returns_empty_array_when_not_cached(): void
    {
        $character = $this->character;

        Cache::forget('character-attack-data-'.$character->id);

        $attackTypes = resolve(CharacterAttackData::class)->fetchAttackTypes($character);

        $this->assertSame([], $attackTypes);
    }

    public function test_fetch_attack_types_returns_cached_attack_types(): void
    {
        $character = $this->character;

        Cache::put('character-attack-data-'.$character->id, [
            'attack_types' => ['attack' => 10],
        ]);

        $attackTypes = resolve(CharacterAttackData::class)->fetchAttackTypes($character);

        $this->assertSame(['attack' => 10], $attackTypes);
    }

    public function test_attack_data_health_is_the_built_health_rounded_to_a_whole_number(): void
    {
        $character = (new InventoryManagement($this->character))
            ->giveItem($this->createItem(['type' => 'helmet', 'dur_mod' => 0.155]), true, 'helmet')
            ->getCharacter();

        $characterStatBuilder = resolve(CharacterStatBuilder::class)->setCharacter($character);
        $builtHealth = $characterStatBuilder->buildHealth();

        $attackData = resolve(CharacterAttackData::class)->attackData($character, $characterStatBuilder);

        $this->assertNotSame(round($builtHealth), $builtHealth);
        $this->assertSame(round($builtHealth), $attackData['health']);
    }

    public function test_attack_data_with_reductions_included_builds_the_voided_health(): void
    {
        $prefix = $this->createItemAffix(['type' => 'prefix', 'dur_mod' => 5.0]);
        $character = (new InventoryManagement($this->character))
            ->giveItem($this->createItem(['type' => 'helmet', 'item_prefix_id' => $prefix->id]), true, 'helmet')
            ->getCharacter();

        $characterStatBuilder = resolve(CharacterStatBuilder::class)->setCharacter($character);
        $characterAttackData = resolve(CharacterAttackData::class);

        $characterAttackData->setIncludeReductions(true);

        $attackData = $characterAttackData->attackData($character, $characterStatBuilder);

        $this->assertNotSame(round($characterStatBuilder->buildHealth()), round($characterStatBuilder->buildHealth(true)));
        $this->assertSame(round($characterStatBuilder->buildHealth(true)), $attackData['health']);
    }
}
