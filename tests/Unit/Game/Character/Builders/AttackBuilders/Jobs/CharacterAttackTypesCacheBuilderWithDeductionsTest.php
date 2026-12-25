<?php

namespace Tests\Unit\Game\Character\Builders\AttackBuilders\Jobs;

use App\Game\Character\Builders\AttackBuilders\Jobs\CharacterAttackTypesCacheBuilderWithDeductions;
use Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class CharacterAttackTypesCacheBuilderWithDeductionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->useMockForAttackDataCache = false;

        parent::setUp();
    }

    public function test_handle_builds_the_attack_cache(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->equipBasicAttackLoadout()->getCharacter();

        Cache::forget('character-attack-data-'.$character->id);

        CharacterAttackTypesCacheBuilderWithDeductions::dispatch($character, 0.1);

        $this->assertNotNull(Cache::get('character-attack-data-'.$character->id));
    }

    public function test_handle_flags_user_for_deletion_when_inventory_is_missing(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $character->inventory()->delete();

        CharacterAttackTypesCacheBuilderWithDeductions::dispatch($character->refresh());

        $this->assertTrue($character->user->refresh()->will_be_deleted);
    }
}
