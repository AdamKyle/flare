<?php

namespace Tests\Unit\Flare\Services;

use App\Game\BattleRewardProcessing\Services\CharacterCurrencyRewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Setup\Character\CharacterFactory;
use Tests\TestCase;

class CharacterCurrencyRewardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_applying_a_corrupted_copper_coin_plan_fails_explicitly_instead_of_awarding_currency(): void
    {
        $character = (new CharacterFactory)->createBaseCharacter()->givePlayerLocation()->getCharacter();
        $character->update(['copper_coins' => 500]);

        $service = resolve(CharacterCurrencyRewardService::class)->setCharacter($character->refresh());

        $earned = $service->applyPlannedCurrencies(['gold' => 0, 'copper_coins' => INF, 'event' => ['active' => false]]);

        $failure = $service->currencyCalculationFailure();
        $character = $service->getCharacter();

        $this->assertInstanceOf(RuntimeException::class, $failure);
        $this->assertSame(0, $earned['copper_coins']);
        $this->assertSame(500, $character->copper_coins);
    }
}
