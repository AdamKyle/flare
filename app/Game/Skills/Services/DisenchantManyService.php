<?php

namespace App\Game\Skills\Services;

use App\Flare\Models\Character;
use App\Flare\Models\InventorySlot;
use App\Flare\Models\Skill;
use App\Game\Character\CharacterInventory\Transformers\CharacterInventoryCountTransformer;
use App\Game\Core\Chance\ChanceCalculator;
use App\Game\Core\Chance\RandomNumberGenerator;
use App\Game\Core\Currency\Services\CurrencyLimit;
use App\Game\Core\Events\UpdateCharacterCurrenciesEvent;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Skills\Events\UpdateSkillEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use League\Fractal\Manager;
use League\Fractal\Resource\Item;

class DisenchantManyService
{
    use ResponseBuilder;

    /**
     * @param SkillCheckService $skillCheckService
     * @param RandomNumberGenerator $randomNumberGenerator
     * @param ChanceCalculator $chanceCalculator
     */
    public function __construct(
        private readonly SkillCheckService $skillCheckService,
        private readonly RandomNumberGenerator $randomNumberGenerator,
        private readonly ChanceCalculator $chanceCalculator,
    ) {}

    /**
     * Disenchant the selected enchanted inventory slots and return the per-item summary.
     *
     * @param Manager $manager
     * @param CharacterInventoryCountTransformer $characterInventoryCountTransformer
     * @param Character $character
     * @param array $params
     * @return array
     */
    public function disenchantMany(Manager $manager, CharacterInventoryCountTransformer $characterInventoryCountTransformer, Character $character, array $params): array
    {
        $slots = $this->fetchEligibleSlots($character, $params);

        if ($slots->isEmpty()) {
            return $this->successResult([
                'message' => 'No eligible items to disenchant.',
                'disenchanted_item' => [],
                'inventory_count' => $this->inventoryCount($manager, $characterInventoryCountTransformer, $character),
            ]);
        }

        $disenchantingSkill = $this->getDisenchantingSkill($character);
        $maxGoldDust = CurrencyLimit::MAX_GOLD_DUST;
        $interestDcThreshold = 500 - (int) (500 * 0.10);
        $runningGoldDustTotal = (int) $character->gold_dust;

        $processedSlotIds = [];
        $perItemSummaries = [];
        $totalGoldDustAwarded = 0;

        foreach ($slots as $slot) {
            $processedSlotIds[] = (int) $slot->id;

            $passed = $this->rollOutcome($disenchantingSkill);

            $awardedForThisItem = $this->awardForItem(
                $passed,
                $runningGoldDustTotal,
                $maxGoldDust,
                $disenchantingSkill,
                $interestDcThreshold
            );

            if ($passed) {
                event(new UpdateSkillEvent($disenchantingSkill));
            }

            $totalGoldDustAwarded += $awardedForThisItem;

            $perItemSummaries[] = $this->buildItemSummary($slot, $passed, $awardedForThisItem);
        }

        $this->finalize($character, $processedSlotIds, $runningGoldDustTotal, $maxGoldDust);

        $character = $character->refresh();

        event(new UpdateCharacterCurrenciesEvent($character));

        return $this->successResult([
            'message' => 'Disenchanted items for: '.number_format($totalGoldDustAwarded).' Gold Dust',
            'disenchanted_item' => $perItemSummaries,
            'inventory_count' => $this->inventoryCount($manager, $characterInventoryCountTransformer, $character),
        ]);
    }

    /**
     * Return the character's flat bag counts.
     *
     * @param Manager $manager
     * @param CharacterInventoryCountTransformer $characterInventoryCountTransformer
     * @param Character $character
     * @return array
     */
    private function inventoryCount(Manager $manager, CharacterInventoryCountTransformer $characterInventoryCountTransformer, Character $character): array
    {
        return $manager->createData(new Item($character, $characterInventoryCountTransformer))->toArray()['data'];
    }

    /**
     * Fetch the selected unequipped enchanted inventory slots that may be disenchanted.
     *
     * @param Character $character
     * @param array $params
     * @return EloquentCollection
     */
    private function fetchEligibleSlots(Character $character, array $params): EloquentCollection
    {
        $query = $this->baseSlotsQuery($character);

        $this->applyIncludeExcludeFilters($query, $params);

        return $query
            ->select(['id', 'item_id'])
            ->with(['item'])
            ->get();
    }

    /**
     * Build the query for the character's unequipped enchanted inventory slots that may be disenchanted.
     *
     * @param Character $character
     * @return Builder
     */
    private function baseSlotsQuery(Character $character): Builder
    {
        return InventorySlot::query()
            ->where('inventory_id', $character->inventory->id)
            ->where('equipped', false)
            ->whereHas('item', static function (Builder $itemQuery): void {
                $itemQuery->whereNotIn('type', ['alchemy', 'quest', 'artifact', 'trinket'])
                    ->where(static function (Builder $affixQuery): void {
                        $affixQuery->whereNotNull('item_prefix_id')
                            ->orWhereNotNull('item_suffix_id');
                    });
            });
    }

    /**
     * Limit the slot query to the selected slot ids, or to every slot but the excluded ones.
     *
     * @param Builder $query
     * @param array $params
     * @return void
     */
    private function applyIncludeExcludeFilters(Builder $query, array $params): void
    {
        if (isset($params['exclude'])) {
            $excludeIds = $params['exclude'];

            if (! empty($excludeIds)) {
                $query->whereNotIn('id', $excludeIds);
            }

            return;
        }

        if (isset($params['ids'])) {
            $includeIds = $params['ids'];

            if (! empty($includeIds)) {
                $query->whereIn('id', $includeIds);
            }
        }
    }

    /**
     * Decide whether the character's disenchanting roll meets the skill's difficulty check; protected as the random-roll test seam.
     *
     * @param Skill $skill
     * @return bool
     */
    protected function rollOutcome(Skill $skill): bool
    {
        $characterRoll = $this->skillCheckService->characterRoll($skill);
        $dcCheck = $this->skillCheckService->getDCCheck($skill);

        if ($characterRoll >= $dcCheck) {
            return true;
        }

        return false;
    }

    /**
     * Return the gold dust one item awards and add it to the capped running total.
     *
     * @param bool $passed
     * @param int $runningGoldDustTotal
     * @param int $maxGoldDust
     * @param Skill $skill
     * @param int $interestDcThreshold
     * @return int
     */
    private function awardForItem(
        bool $passed,
        int &$runningGoldDustTotal,
        int $maxGoldDust,
        Skill $skill,
        int $interestDcThreshold
    ): int {
        if ($runningGoldDustTotal >= $maxGoldDust) {
            return 0;
        }

        if (! $passed) {
            $runningGoldDustTotal = $this->capAt($runningGoldDustTotal + 1, $maxGoldDust);

            return 1;
        }

        $baseGoldDust = $this->computeBaseGoldDust($skill);
        $runningGoldDustTotal = $this->capAt($runningGoldDustTotal + $baseGoldDust, $maxGoldDust);

        if ($this->passesInterest($interestDcThreshold)) {
            $runningGoldDustTotal = $this->capAt(
                $runningGoldDustTotal + (int) floor($runningGoldDustTotal * 0.05),
                $maxGoldDust
            );
        }

        return $baseGoldDust;
    }

    /**
     * Cap a value at the provided maximum.
     *
     * @param int $value
     * @param int $cap
     * @return int
     */
    private function capAt(int $value, int $cap): int
    {
        if ($value >= $cap) {
            return $cap;
        }

        return $value;
    }

    /**
     * Roll the base gold dust for a passed disenchant, including the skill bonus.
     *
     * @param Skill $skill
     * @return int
     */
    private function computeBaseGoldDust(Skill $skill): int
    {
        $baseGoldDust = $this->randomNumberGenerator->numberBetween(2, 1150);
        $baseGoldDust = (int) floor($baseGoldDust + ($baseGoldDust * (float) $skill->bonus));

        return $baseGoldDust;
    }

    /**
     * Decide whether the interest roll passes, awarding 5% more gold dust; protected as the random-roll test seam.
     *
     * @param int $interestDcThreshold
     * @return bool
     */
    protected function passesInterest(int $interestDcThreshold): bool
    {
        $successPercentage = ((501 - $interestDcThreshold) / 500) * 100;

        return $this->chanceCalculator->passesPercentage($successPercentage);
    }

    /**
     * Build the per-item summary for the response.
     *
     * @param InventorySlot $slot
     * @param bool $passed
     * @param int $awarded
     * @return array
     */
    private function buildItemSummary(InventorySlot $slot, bool $passed, int $awarded): array
    {
        return [
            'name' => (string) $slot->item->affix_name,
            'status' => $passed ? 'passed' : 'failed',
            'gold_dust' => $awarded,
        ];
    }

    /**
     * Delete the processed slots and save the character's capped gold dust.
     *
     * @param Character $character
     * @param array $processedSlotIds
     * @param int $finalGoldDustTotal
     * @param int $maxGoldDust
     * @return void
     */
    private function finalize(
        Character $character,
        array $processedSlotIds,
        int $finalGoldDustTotal,
        int $maxGoldDust
    ): void {
        if (! empty($processedSlotIds)) {
            InventorySlot::whereIn('id', $processedSlotIds)->delete();
        }

        $character->update([
            'gold_dust' => $finalGoldDustTotal > $maxGoldDust ? $maxGoldDust : $finalGoldDustTotal,
        ]);
    }

    /**
     * Return the character's Disenchanting skill, or an empty skill when the character has none.
     *
     * @param Character $character
     * @return Skill
     */
    private function getDisenchantingSkill(Character $character): Skill
    {
        $skill = $character->skills->first(static function ($skillCandidate) {
            return $skillCandidate->type()->isDisenchanting();
        });

        if ($skill instanceof Skill) {
            return $skill;
        }

        return new Skill();
    }
}
