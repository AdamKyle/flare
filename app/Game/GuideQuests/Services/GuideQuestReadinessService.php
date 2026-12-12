<?php

namespace App\Game\GuideQuests\Services;

use App\Flare\Models\BatchCrafting;
use App\Flare\Models\Character;
use App\Flare\Models\GuideQuest;
use App\Game\Automation\Values\AutomationType;
use App\Game\GuideQuests\Values\GuideQuestRequirement;

class GuideQuestReadinessService
{
    /**
     * @param GuideQuestRequirementsService $guideQuestRequirementsService
     */
    public function __construct(
        private readonly GuideQuestRequirementsService $guideQuestRequirementsService,
    ) {}

    /**
     * Determine whether the Character satisfies every Guide Quest requirement.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @param bool $ignoreAutomation
     * @return bool
     */
    public function canHandIn(Character $character, GuideQuest $quest, bool $ignoreAutomation = false): bool
    {
        if ($character->questsCompleted()->where('guide_quest_id', $quest->id)->exists()) {
            return false;
        }

        if (! $ignoreAutomation && $character->currentAutomations()->where('type', AutomationType::EXPLORING->value)->exists()) {
            return false;
        }

        if (! empty($quest->required_batch_crafted_items) && $this->hasActiveBatchCrafting($character)) {
            return false;
        }

        $completedRequirements = $this->completedRequirements($character, $quest);

        if (empty($completedRequirements)) {
            return false;
        }

        return empty(array_diff($this->requiredAttributeNames($quest), $completedRequirements));
    }

    /**
     * Return the Guide Quest requirement keys completed by the Character.
     *
     * @param Character $character
     * @param GuideQuest $quest
     * @return array
     */
    public function completedRequirements(Character $character, GuideQuest $quest): array
    {
        return $this->guideQuestRequirementsService->completedRequirements($character, $quest);
    }

    /**
     * List the requirement keys the Guide Quest needs completed before it can be handed in.
     *
     * @param GuideQuest $quest
     * @return array
     */
    private function requiredAttributeNames(GuideQuest $quest): array
    {
        $companionAttributes = [
            'required_skill',
            'required_training_skill',
            'required_passive_skill',
            'required_faction_id',
            'required_secondary_skill',
            'required_skill_type',
            'required_kingdom_building_id',
            'required_batch_crafting_type',
        ];

        $names = collect($quest->getAttributes())
            ->filter(fn (mixed $value, string $key): bool => str_contains($key, 'required')
                && ! in_array($key, $companionAttributes, true)
                && ! is_null($value))
            ->keys()
            ->all();

        $unprefixedRequirements = [
            'be_on_game_map' => GuideQuestRequirement::ON_GAME_MAP_NAME->value,
            'secondary_quest_item_id' => GuideQuestRequirement::SECONDARY_QUEST_ITEM_ID->value,
        ];

        $setUnprefixedRequirements = array_filter(
            $unprefixedRequirements,
            fn (string $column): bool => ! is_null($quest->getAttribute($column)),
            ARRAY_FILTER_USE_KEY,
        );

        $setFlagRequirements = array_filter(
            [GuideQuestRequirement::PLEDGED_TO_FACTION->value, GuideQuestRequirement::ASSISTING_NPC->value],
            fn (string $flag): bool => $quest->getAttribute($flag) === true,
        );

        return array_merge($names, array_values($setUnprefixedRequirements), array_values($setFlagRequirements));
    }

    /**
     * Determine whether the Character has active Batch Crafting work.
     *
     * @param Character $character
     * @return bool
     */
    private function hasActiveBatchCrafting(Character $character): bool
    {
        return BatchCrafting::where('character_id', $character->id)
            ->whereNull('completed_at')
            ->exists();
    }
}
