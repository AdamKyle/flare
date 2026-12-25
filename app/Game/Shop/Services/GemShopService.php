<?php

namespace App\Game\Shop\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GemBagSlot;
use App\Game\Character\CharacterInventory\Services\CharacterGemBagService;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Gems\Values\GemTierValue;

class GemShopService
{
    use ResponseBuilder;

    /**
     * @param CharacterGemBagService $characterGemBagService
     */
    public function __construct(private readonly CharacterGemBagService $characterGemBagService) {}

    /**
     * Sell one of the character's gem stacks for currencies.
     *
     * @param Character $character
     * @param int $gemBagSlotId
     * @return array
     */
    public function sellGem(Character $character, int $gemBagSlotId): array
    {
        $gemBagSlot = $character->gemBag->gemSlots->find($gemBagSlotId);

        if (is_null($gemBagSlot)) {
            return $this->errorResult('Gem not found. Nothing to sell.');
        }

        $cost = $this->getCurrencyBack($gemBagSlot);

        $gemBagSlot->delete();

        $character = $this->addCappedCurrencies($character, $cost);

        $message = 'You sold the gem for: '.number_format($cost['gold_dust']).' Gold Dust, '.
            number_format($cost['shards']).' Shards and '.number_format($cost['copper_coins']).' Copper Coins.';

        return $this->successResult([
            'gems' => $this->characterGemBagService->getGems($character),
            'message' => $message,
        ]);
    }

    /**
     * Sell every gem stack in the character's Gem Bag for currencies.
     *
     * @param Character $character
     * @return array
     */
    public function sellAllGems(Character $character): array
    {
        $earned = ['gold_dust' => 0, 'shards' => 0, 'copper_coins' => 0];

        foreach ($character->gemBag->gemSlots as $slot) {
            $cost = $this->getCurrencyBack($slot);

            $earned['gold_dust'] += $cost['gold_dust'];
            $earned['shards'] += $cost['shards'];
            $earned['copper_coins'] += $cost['copper_coins'];

            $slot->delete();
        }

        $character = $this->addCappedCurrencies($character, $earned);

        $message = 'You sold the gems for: '.number_format($earned['gold_dust']).' Gold Dust, '.
            number_format($earned['shards']).' Shards and '.number_format($earned['copper_coins']).' Copper Coins.';

        return $this->successResult([
            'gems' => $this->characterGemBagService->getGems($character),
            'message' => $message,
        ]);
    }

    /**
     * Add the earned currencies to the character, capped at each currency limit, and send the updates.
     *
     * @param Character $character
     * @param array $earned
     * @return Character
     */
    private function addCappedCurrencies(Character $character, array $earned): Character
    {
        $character->update([
            'gold_dust' => min($earned['gold_dust'] + $character->gold_dust, CurrencyLimit::MAX_GOLD_DUST),
            'shards' => min($earned['shards'] + $character->shards, CurrencyLimit::MAX_SHARDS),
            'copper_coins' => min($earned['copper_coins'] + $character->copper_coins, CurrencyLimit::MAX_COPPER),
        ]);

        $character = $character->refresh();

        event(new UpdateCharacterCurrenciesEvent($character));
        event(new UpdateCharacterInventoryCountEvent($character));

        return $character;
    }

    /**
     * Return the currencies a gem stack sells for.
     *
     * @param GemBagSlot $gemBagSlot
     * @return array
     */
    private function getCurrencyBack(GemBagSlot $gemBagSlot): array
    {
        $cost = (new GemTierValue($gemBagSlot->gem->tier))->maxForTier()['cost'];

        return [
            'gold_dust' => floor(($cost['gold_dust'] * 0.15) * $gemBagSlot->amount),
            'shards' => floor(($cost['shards'] * 0.15) * $gemBagSlot->amount),
            'copper_coins' => floor(($cost['copper_coins'] * 0.15) * $gemBagSlot->amount),
        ];
    }
}
