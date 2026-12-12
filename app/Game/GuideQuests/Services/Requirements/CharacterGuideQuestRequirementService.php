<?php

namespace App\Game\GuideQuests\Services\Requirements;

use App\Flare\Models\Character;
use App\Flare\Models\GuideQuest;
use App\Game\GuideQuests\Values\GuideQuestRequirement;

class CharacterGuideQuestRequirementService
{
    /**
     * Return completed Character requirement keys.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return array
     */
    public function completedRequirements(Character $character, GuideQuest $quest): array
    {
        $completedRequirements = array_filter([
            $this->level($character, $quest),
            $this->reincarnations($character, $quest),
            $this->fameLevel($character, $quest),
            $this->pledgedToFaction($character, $quest),
            $this->assistingNpc($character, $quest),
            $this->specialtyType($character, $quest),
            $this->holyStacks($character, $quest),
            $this->classRanksEquipped($character, $quest),
            $this->classRankLevel($character, $quest),
            $this->totalStats($character, $quest),
        ]);
        $completedRequirements = array_merge(
            $completedRequirements,
            $this->currencies($character, $quest),
            $this->individualStats($character, $quest),
        );

        return array_values(array_unique($completedRequirements));
    }

    /**
     * Return the completed Character level requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function level(Character $character, GuideQuest $quest): ?string
    {
        return ! is_null($quest->required_level) && $character->level >= $quest->required_level
            ? GuideQuestRequirement::LEVEL->value
            : null;
    }

    /**
     * Return the completed reincarnation requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function reincarnations(Character $character, GuideQuest $quest): ?string
    {
        return ! is_null($quest->required_reincarnation_amount)
            && $character->times_reincarnated >= $quest->required_reincarnation_amount
                ? GuideQuestRequirement::REINCARNATION_AMOUNT->value
                : null;
    }

    /**
     * Return the completed Faction Loyalty fame requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function fameLevel(Character $character, GuideQuest $quest): ?string
    {
        if (is_null($quest->required_fame_level)) {
            return null;
        }

        $faction = $character->factionLoyalties()->where('is_pledged', true)->first();

        if (is_null($faction)) {
            return null;
        }

        $npc = $faction->factionLoyaltyNpcs()->where('currently_helping', true)->first();

        return ! is_null($npc) && $npc->current_level >= $quest->required_fame_level
            ? GuideQuestRequirement::FAME_LEVEL->value
            : null;
    }

    /**
     * Return the completed pledged Faction Loyalty requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function pledgedToFaction(Character $character, GuideQuest $quest): ?string
    {
        if (! $quest->must_be_pledged_to_faction) {
            return null;
        }

        return $character->factionLoyalties()->where('is_pledged', true)->exists()
            ? GuideQuestRequirement::PLEDGED_TO_FACTION->value
            : null;
    }

    /**
     * Return the completed assisting Faction Loyalty NPC requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function assistingNpc(Character $character, GuideQuest $quest): ?string
    {
        if (! $quest->must_be_assisting_npc) {
            return null;
        }

        $faction = $character->factionLoyalties()->where('is_pledged', true)->first();

        if (is_null($faction)) {
            return null;
        }

        return $faction->factionLoyaltyNpcs()->where('currently_helping', true)->exists()
            ? GuideQuestRequirement::ASSISTING_NPC->value
            : null;
    }

    /**
     * Return the completed Item specialty requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function specialtyType(Character $character, GuideQuest $quest): ?string
    {
        if (is_null($quest->required_specialty_type)) {
            return null;
        }

        $inInventory = $character->inventory->slots->contains(
            fn ($slot): bool => $slot->item->specialty_type === $quest->required_specialty_type,
        );
        $inSet = $character->inventorySets->contains(
            fn ($set): bool => $set->slots->contains(
                fn ($slot): bool => $slot->item->specialty_type === $quest->required_specialty_type,
            ),
        );

        return $inInventory || $inSet ? GuideQuestRequirement::SPECIALTY_TYPE->value : null;
    }

    /**
     * Return the completed Holy Stack requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function holyStacks(Character $character, GuideQuest $quest): ?string
    {
        return ! is_null($quest->required_holy_stacks)
            && $character->getInformation()->holyInfo()->getTotalAppliedStacks() >= $quest->required_holy_stacks
                ? GuideQuestRequirement::HOLY_STACKS->value
                : null;
    }

    /**
     * Return the completed equipped Class Special requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function classRanksEquipped(Character $character, GuideQuest $quest): ?string
    {
        return ! is_null($quest->required_class_specials_equipped)
            && $character->classSpecialsEquipped()->count() >= $quest->required_class_specials_equipped
                ? GuideQuestRequirement::CLASS_SPECIALS_EQUIPPED->value
                : null;
    }

    /**
     * Return the completed Class Rank level requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function classRankLevel(Character $character, GuideQuest $quest): ?string
    {
        if (is_null($quest->required_class_rank_level)) {
            return null;
        }

        return $character->classRanks->where('level', '>=', $quest->required_class_rank_level)->isNotEmpty()
            ? GuideQuestRequirement::CLASS_RANK_LEVEL->value
            : null;
    }

    /**
     * Return completed currency requirement keys.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return array
     */
    private function currencies(Character $character, GuideQuest $quest): array
    {
        return collect(GuideQuestRequirement::currencyRequirements())
            ->filter(fn (GuideQuestRequirement $requirement, string $currency): bool => ! is_null($quest->{$requirement->value}) && $character->{$currency} >= $quest->{$requirement->value})
            ->map(fn (GuideQuestRequirement $requirement): string => $requirement->value)
            ->values()
            ->all();
    }

    /**
     * Return the completed total-stat requirement key.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return string|null
     */
    private function totalStats(Character $character, GuideQuest $quest): ?string
    {
        if (is_null($quest->required_stats)) {
            return null;
        }

        $complete = collect(array_keys(GuideQuestRequirement::statRequirements()))->every(
            fn (string $stat): bool => $character->getInformation()->statMod($stat) >= $quest->required_stats,
        );

        return $complete ? GuideQuestRequirement::STATS->value : null;
    }

    /**
     * Return completed individual-stat requirement keys.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return array
     */
    private function individualStats(Character $character, GuideQuest $quest): array
    {
        return collect(GuideQuestRequirement::statRequirements())
            ->filter(fn (GuideQuestRequirement $requirement, string $stat): bool => ! is_null($quest->{$requirement->value}) && $character->getInformation()->statMod($stat) >= $quest->{$requirement->value})
            ->map(fn (GuideQuestRequirement $requirement): string => $requirement->value)
            ->values()
            ->all();
    }
}
