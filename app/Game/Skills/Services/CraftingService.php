<?php

namespace App\Game\Skills\Services;

use App\Flare\Models\Character;
use App\Flare\Models\GameSkill;
use App\Flare\Models\Item;
use App\Flare\Models\Skill;
use App\Flare\Pagination\Pagination;
use App\Game\Core\Events\CraftedItemTimeOutEvent;
use App\Game\Core\Events\UpdateCharacterInventoryCountEvent;
use App\Game\Core\Items\Values\ArmourType;
use App\Game\Core\Items\Values\ItemType;
use App\Game\Core\Traits\ResponseBuilder;
use App\Game\Factions\FactionLoyalty\Events\FactionLoyaltyUpdate;
use App\Game\Factions\FactionLoyalty\Services\FactionLoyaltyService;
use App\Game\Messages\Events\ServerMessageEvent;
use App\Game\Messages\Types\CharacterMessageTypes;
use App\Game\Messages\Types\CraftingMessageTypes;
use App\Game\Skills\Handlers\HandleUpdatingCraftingGlobalEventGoal;
use App\Game\Skills\Handlers\UpdateCraftingTasksForFactionLoyalty;
use App\Game\Skills\Services\Traits\UpdateCharacterCurrency;
use App\Game\Skills\Transformers\CraftableItemTransformer;
use App\Game\Skills\Values\CraftingMessageMode;
use App\Game\Skills\Values\CraftingSkillGroup;
use Facades\App\Game\Messages\Handlers\ServerMessageHandler;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class CraftingService
{
    use ResponseBuilder, UpdateCharacterCurrency;

    private bool $craftForNpc = false;

    private bool $craftForEvent = false;

    private ?int $lastCraftedInventorySlotId = null;

    /**
     * @param SkillService $skillService
     * @param ItemListCostTransformerService $itemListCostTransformerService
     * @param SkillCheckService $skillCheckService
     * @param UpdateCraftingTasksForFactionLoyalty $updateCraftingTasksForFactionLoyalty
     * @param HandleUpdatingCraftingGlobalEventGoal $handleUpdatingCraftingGlobalEventGoal
     * @param FactionLoyaltyService $factionLoyaltyService
     * @param Pagination $pagination
     * @param CraftableItemTransformer $craftableItemTransformer
     */
    public function __construct(
        private readonly SkillService $skillService,
        private readonly ItemListCostTransformerService $itemListCostTransformerService,
        private readonly SkillCheckService $skillCheckService,
        private readonly UpdateCraftingTasksForFactionLoyalty $updateCraftingTasksForFactionLoyalty,
        private readonly HandleUpdatingCraftingGlobalEventGoal $handleUpdatingCraftingGlobalEventGoal,
        private readonly FactionLoyaltyService $factionLoyaltyService,
        private readonly Pagination $pagination,
        private readonly CraftableItemTransformer $craftableItemTransformer,
    ) {}

    /**
     * Fetch all craftable items for a character matching the requested crafting type(s).
     *
     * @param Character $character
     * @param array $params
     * @param bool $merchantMessage
     * @return Collection
     */
    public function fetchCraftableItems(Character $character, array $params, bool $merchantMessage = true): Collection
    {
        $skill = $this->fetchCraftingSkill($character, $params['crafting_type']);

        return $this->getItems($character, $skill, $params['crafting_type'], $merchantMessage);
    }

    /**
     * Fetch a page of craftable items for a character, filtered by search text, armour subtype and item type.
     *
     * @param Character $character
     * @param array $craftingParams
     * @param int $perPage
     * @param int $page
     * @param string $searchText
     * @param string $armourSubtype
     * @param string $itemType
     * @param bool $merchantMessage
     * @return array
     */
    public function fetchPaginatedCraftableItems(
        Character $character,
        array $craftingParams,
        int $perPage,
        int $page,
        string $searchText = '',
        string $armourSubtype = '',
        string $itemType = '',
        bool $merchantMessage = true
    ): array {
        $skill = $this->fetchCraftingSkill($character, $craftingParams['crafting_type']);

        $query = $this->buildCraftableItemsQuery($skill, $craftingParams['crafting_type']);

        if ($searchText !== '') {
            $query->where(function ($subQuery) use ($searchText) {
                $subQuery->where('name', 'LIKE', '%'.$searchText.'%')
                    ->orWhere('type', 'LIKE', '%'.$searchText.'%')
                    ->orWhere('crafting_type', 'LIKE', '%'.$searchText.'%');
            });
        }

        if ($armourSubtype !== '') {
            $query->where('type', $armourSubtype);
        }

        if ($itemType !== '') {
            $query->where('type', $itemType);
        }

        $paginator = $query->orderBy('skill_level_required')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $paginator->setCollection(
            $this->itemListCostTransformerService->reduceCostOfCraftingItems($character, $paginator->getCollection(), $merchantMessage)
        );

        return $this->pagination->transformLengthAwarePaginator($paginator, $this->craftableItemTransformer);
    }

    /**
     * Return the character's current crafting XP progress for the requested crafting type.
     *
     * @param Character $character
     * @param string|array $type
     * @return array
     */
    public function getCraftingXP(Character $character, string|array $type): array
    {
        $skill = $this->fetchCraftingSkill($character, $type);

        return [
            'current_xp' => $skill->xp,
            'next_level_xp' => $skill->xp_max,
            'skill_name' => $skill->name,
            'level' => $skill->level,
        ];
    }

    /**
     * Resolve the crafting type whose skill crafts the requested type(s), where any weapon type means Weapon Crafting.
     *
     * @param string|array $craftingType
     * @return string|array
     */
    private function resolveCraftingSkillType(string|array $craftingType): string|array
    {
        $weaponTypes = ItemType::validWeapons();

        if (is_array($craftingType) && empty(array_diff($craftingType, $weaponTypes))) {
            return 'weapon';
        }

        if (! is_array($craftingType) && in_array($craftingType, $weaponTypes)) {
            return 'weapon';
        }

        return $craftingType;
    }

    /**
     * Return the character's current and maximum Inventory counts.
     *
     * @param Character $character
     * @return array
     */
    public function getInventoryCount(Character $character): array
    {
        return [
            'current_count' => $character->getInventoryCount(),
            'max_inventory' => $character->inventory_max,
        ];
    }

    /**
     * Return the character's current and maximum Alchemy Bag counts.
     *
     * @param Character $character
     * @return array
     */
    public function getAlchemyBagCount(Character $character): array
    {
        return [
            'current_count' => $character->getAlchemyBagCount(),
            'max_inventory' => $character->alchemy_bag_limit,
        ];
    }

    /**
     * Return the character's current and maximum Gem Bag counts.
     *
     * @param Character $character
     * @return array
     */
    public function getGemBagCount(Character $character): array
    {
        return [
            'current_count' => $character->getGemBagCount(),
            'max_inventory' => $character->gem_bag_limit,
        ];
    }

    /**
     * Resolve the highest currently craftable item for each requested item type in one query.
     *
     * @param Skill $skill
     * @param string $craftingType
     * @param array $itemTypes
     * @return Collection
     */
    public function fetchBestCraftableItemsByTypeForAutomation(Skill $skill, string $craftingType, array $itemTypes): Collection
    {
        $items = $this->buildCraftableItemsQuery($skill, $craftingType)
            ->whereIn('type', $itemTypes)
            ->orderByDesc('skill_level_required')
            ->orderBy('id')
            ->get();

        return $items->groupBy('type')->map(fn (Collection $itemsForType): Item => $itemsForType->first());
    }

    /**
     * Resolve the highest currently craftable weapon of the requested weapon type, or null when none is craftable.
     *
     * @param Character $character
     * @param string $weaponType
     * @return Item|null
     */
    public function findBestCraftableWeaponForAutomation(Character $character, string $weaponType): ?Item
    {
        $skill = $this->getCraftingSkillForAutomation($character, $weaponType);

        if (is_null($skill)) {
            return null;
        }

        return $this->baseCraftableItemsQuery($skill)
            ->where(function (Builder $query) use ($weaponType): void {
                $query->where('type', $weaponType)
                    ->orWhere('default_position', $weaponType);
            })
            ->orderByDesc('skill_level_required')
            ->orderBy('id')
            ->first();
    }

    /**
     * Resolve the highest currently craftable Shield through Armour Crafting, or null when none is craftable.
     *
     * @param Character $character
     * @return Item|null
     */
    public function findBestCraftableShieldForAutomation(Character $character): ?Item
    {
        $skill = $this->getCraftingSkillForAutomation($character, 'armour');

        if (is_null($skill)) {
            return null;
        }

        return $this->baseCraftableItemsQuery($skill)
            ->where('crafting_type', 'armour')
            ->where('type', 'shield')
            ->orderByDesc('skill_level_required')
            ->orderBy('id')
            ->first();
    }

    /**
     * Attempt to craft the requested item, charging Gold only when it is picked up or the craft fails.
     *
     * @param Character $character
     * @param array $params
     * @return bool
     */
    public function craft(Character $character, array $params): bool
    {
        $this->lastCraftedInventorySlotId = null;

        $this->craftForNpc = $params['craft_for_npc'];

        $this->craftForEvent = $params['craft_for_event'];

        $item = Item::find($params['item_to_craft']);

        $skill = $this->fetchCraftingSkill($character, $params['type']);

        if (is_null($item)) {
            event(new ServerMessageEvent($character->user, 'Invalid Item'));

            return false;
        }

        if (! ($params['skip_crafting_timeout'] ?? false)) {
            $this->handleCraftingTimeOut($character, $item);
        }

        $cost = $this->getItemCost($character, $item);

        if ($cost > $character->gold) {
            ServerMessageHandler::handleMessage($character->user, CharacterMessageTypes::NOT_ENOUGH_GOLD);

            return false;
        }

        return $this->attemptToCraftItem($character, $skill, $item);
    }

    /**
     * Return the inventory slot id created by the most recent successful craft, or null when nothing was picked up.
     *
     * @return int|null
     */
    public function getLastCraftedInventorySlotId(): ?int
    {
        return $this->lastCraftedInventorySlotId;
    }

    /**
     * Craft an item for Batch Crafting without picking it up, reporting failures as results instead of throwing.
     *
     * @param Character $character
     * @param Item $item
     * @param string $craftingType
     * @param CraftingMessageMode $messageMode
     * @param callable|null $destinationCreator
     * @return array
     */
    public function craftForBatch(
        Character $character,
        Item $item,
        string $craftingType,
        CraftingMessageMode $messageMode = CraftingMessageMode::STANDARD,
        ?callable $destinationCreator = null,
    ): array {
        $skill = $this->fetchCraftingSkill($character, $craftingType);

        $cost = $this->getItemCost($character, $item);

        if ($cost > $character->gold) {
            ServerMessageHandler::handleMessage($character->user, CharacterMessageTypes::NOT_ENOUGH_GOLD);

            return ['success' => false, 'item' => null, 'reason' => 'not_enough_gold', 'xp_gained' => 0, 'destination' => null];
        }

        $result = $this->attemptToCraftItemForBatch($character, $skill, $item, $messageMode);

        if (! $result['success'] || is_null($destinationCreator)) {
            return $result + ['destination' => null];
        }

        $destination = $destinationCreator($result['item']);

        if (! is_array($destination)) {
            return ['success' => false, 'item' => null, 'reason' => 'destination_failed', 'xp_gained' => 0, 'destination' => null];
        }

        return $result + ['destination' => $destination];
    }

    /**
     * Attempt a Batch Crafting craft with the same server messages as manual crafting, minus the routine ones in batch mode.
     *
     * @param Character $character
     * @param Skill $skill
     * @param Item $item
     * @param CraftingMessageMode $messageMode
     * @return array
     */
    private function attemptToCraftItemForBatch(Character $character, Skill $skill, Item $item, CraftingMessageMode $messageMode = CraftingMessageMode::STANDARD): array
    {
        $suppressRoutineMessages = $messageMode === CraftingMessageMode::BATCH_CRAFTING;

        if ($skill->level < $item->skill_level_required) {
            ServerMessageHandler::handleMessage($character->user, CraftingMessageTypes::TO_HARD_TO_CRAFT);

            return ['success' => false, 'item' => null, 'reason' => 'skill_too_low', 'xp_gained' => 0];
        }

        if ($skill->level > $item->skill_level_trivial) {
            $this->sendRoutineCraftMessage($character, $suppressRoutineMessages, CraftingMessageTypes::TO_EASY_TO_CRAFT);

            $this->updateCharacterGold($character, $item);

            $this->sendRoutineCraftMessage($character, $suppressRoutineMessages, CraftingMessageTypes::CRAFTED, $item->name);

            return ['success' => true, 'item' => $item, 'reason' => null, 'xp_gained' => 0];
        }

        $characterRoll = $this->skillCheckService->characterRoll($skill);
        $dcCheck = $this->skillCheckService->getDCCheck($skill, 0);

        if ($dcCheck < $characterRoll) {
            $xpGained = $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);

            $this->updateCharacterGold($character, $item);

            $this->sendRoutineCraftMessage($character, $suppressRoutineMessages, CraftingMessageTypes::CRAFTED, $item->name);

            return ['success' => true, 'item' => $item, 'reason' => null, 'xp_gained' => $xpGained];
        }

        ServerMessageHandler::handleMessage($character->user, CraftingMessageTypes::FAILED_TO_CRAFT, $item->name);

        $this->updateCharacterGold($character, $item);

        return ['success' => false, 'item' => null, 'reason' => 'failed_roll', 'xp_gained' => 0];
    }

    /**
     * Send a routine craft message unless Batch Crafting suppresses routine messages.
     *
     * @param Character $character
     * @param bool $suppressRoutineMessages
     * @param CraftingMessageTypes $messageType
     * @param string|null $itemName
     * @return void
     */
    private function sendRoutineCraftMessage(Character $character, bool $suppressRoutineMessages, CraftingMessageTypes $messageType, ?string $itemName = null): void
    {
        if ($suppressRoutineMessages) {
            return;
        }

        ServerMessageHandler::handleMessage($character->user, $messageType, $itemName);
    }

    /**
     * Return the character's crafting skill for the requested crafting type, or null when no such skill exists.
     *
     * @param Character $character
     * @param string $craftingType
     * @return Skill|null
     */
    public function getCraftingSkillForAutomation(Character $character, string $craftingType): ?Skill
    {
        $gameSkill = GameSkill::where('name', ucfirst($this->resolveCraftingSkillType($craftingType)).' Crafting')->first();

        if (is_null($gameSkill)) {
            return null;
        }

        return Skill::where('game_skill_id', $gameSkill->id)
            ->where('character_id', $character->id)
            ->first();
    }

    /**
     * Resolve the character's Crafting skills for the requested Crafting skill groups in one operation.
     *
     * @param Character $character
     * @param array $craftingGroups
     * @return SupportCollection
     */
    public function resolveCraftingSkillsForGroups(Character $character, array $craftingGroups): SupportCollection
    {
        $gameSkillNames = array_map(fn (CraftingSkillGroup $group): string => $group->skillName(), $craftingGroups);

        $gameSkillsByName = GameSkill::whereIn('name', $gameSkillNames)->get()->keyBy('name');

        $skillsByGameSkillId = Skill::where('character_id', $character->id)
            ->whereIn('game_skill_id', $gameSkillsByName->pluck('id'))
            ->get()
            ->keyBy('game_skill_id');

        return collect($craftingGroups)->mapWithKeys(function (CraftingSkillGroup $group) use ($gameSkillsByName, $skillsByGameSkillId): array {
            $gameSkill = $gameSkillsByName->get($group->skillName());

            return [$group->value => is_null($gameSkill) ? null : $skillsByGameSkillId->get($gameSkill->id)];
        });
    }

    /**
     * Return the Gold cost to craft the item for the character, for automation use.
     *
     * @param Character $character
     * @param Item $item
     * @return int
     */
    public function getItemCostForAutomation(Character $character, Item $item): int
    {
        return $this->getItemCost($character, $item);
    }

    /**
     * Fetch every currently craftable, non-trivial candidate item for one Crafting skill group in one query.
     *
     * @param Skill $skill
     * @param CraftingSkillGroup $group
     * @return Collection
     */
    public function fetchMeaningfulExperienceCandidates(Skill $skill, CraftingSkillGroup $group): Collection
    {
        $query = $this->baseCraftableItemsQuery($skill)
            ->where('skill_level_trivial', '>=', $skill->level);

        match ($group) {
            CraftingSkillGroup::WEAPON => $query->where(function (Builder $subQuery): void {
                $subQuery->whereIn('type', ItemType::validWeapons())
                    ->orWhereIn('default_position', ItemType::validWeapons());
            }),
            CraftingSkillGroup::ARMOUR => $query->where('crafting_type', 'armour'),
            CraftingSkillGroup::RING => $query->where('crafting_type', 'ring'),
            CraftingSkillGroup::SPELL => $query->where('crafting_type', 'spell'),
        };

        return $query->orderByDesc('skill_level_required')->orderBy('id')->get();
    }

    /**
     * Resolve the cheapest currently craftable item for the target, breaking cost ties by the lower item id.
     *
     * @param Skill $skill
     * @param string|array $craftingType
     * @param string|null $itemType
     * @return Item|null
     */
    public function findInexpensiveCraftableItem(Skill $skill, string|array $craftingType, ?string $itemType = null): ?Item
    {
        $query = $this->buildCraftableItemsQuery($skill, $craftingType);

        if (! is_null($itemType)) {
            $query->where('type', $itemType);
        }

        return $query->orderBy('cost')->orderBy('id')->first();
    }

    /**
     * Resolve the cheapest currently craftable item for each Crafting skill group with a resolved skill, in one query.
     *
     * @param SupportCollection $skillsByGroup
     * @return SupportCollection
     */
    public function findInexpensiveCraftableItemsForGroups(SupportCollection $skillsByGroup): SupportCollection
    {
        $eligibleGroups = collect(CraftingSkillGroup::cases())
            ->filter(fn (CraftingSkillGroup $group): bool => ! is_null($skillsByGroup->get($group->value)));

        if ($eligibleGroups->isEmpty()) {
            return collect();
        }

        $itemsByGroup = $this->fetchCraftableCandidatesForGroups($eligibleGroups, $skillsByGroup);

        return $eligibleGroups->mapWithKeys(function (CraftingSkillGroup $group) use ($itemsByGroup): array {
            $cheapest = $itemsByGroup->get($group->value, collect())
                ->sortBy([['cost', 'asc'], ['id', 'asc']])
                ->first();

            return [$group->value => $cheapest];
        });
    }

    /**
     * Fetch every currently craftable candidate item across the requested Crafting skill groups, in one query.
     *
     * @param SupportCollection $eligibleGroups
     * @param SupportCollection $skillsByGroup
     * @return SupportCollection
     */
    private function fetchCraftableCandidatesForGroups(SupportCollection $eligibleGroups, SupportCollection $skillsByGroup): SupportCollection
    {
        $items = Item::with(['itemPrefix', 'itemSuffix', 'appliedHolyStacks', 'itemSkillProgressions'])
            ->where('can_craft', true)
            ->whereNull('item_prefix_id')
            ->whereNull('item_suffix_id')
            ->doesntHave('appliedHolyStacks')
            ->doesntHave('sockets')
            ->where(function (Builder $query) use ($eligibleGroups, $skillsByGroup): void {
                foreach ($eligibleGroups as $group) {
                    $skill = $skillsByGroup->get($group->value);

                    $query->orWhere(function (Builder $subQuery) use ($group, $skill): void {
                        $this->constrainQueryToCraftingGroup($subQuery, $group)->where('skill_level_required', '<=', $skill->level);
                    });
                }
            })
            ->get();

        return $items->groupBy(fn (Item $item): ?string => $this->resolveCraftingSkillGroupForItem($item)?->value);
    }

    /**
     * Constrain a query to items belonging to the given Crafting skill group.
     *
     * @param Builder $query
     * @param CraftingSkillGroup $group
     * @return Builder
     */
    private function constrainQueryToCraftingGroup(Builder $query, CraftingSkillGroup $group): Builder
    {
        return match ($group) {
            CraftingSkillGroup::WEAPON => $query->whereIn('type', ItemType::validWeapons()),
            CraftingSkillGroup::ARMOUR => $query->where('crafting_type', 'armour'),
            CraftingSkillGroup::RING => $query->where('crafting_type', 'ring'),
            CraftingSkillGroup::SPELL => $query->where('crafting_type', 'spell'),
        };
    }

    /**
     * Determine whether the given Crafting skill has reached its maximum level.
     *
     * @param Skill $skill
     * @return bool
     */
    public function isSkillMaxed(Skill $skill): bool
    {
        return $skill->level >= $skill->max_level;
    }

    /**
     * Resolve one item by id only when the character can currently craft it, using the normal craftability rules.
     *
     * @param Character $character
     * @param int $itemId
     * @return Item|null
     */
    public function findCraftableItemForAutomation(Character $character, int $itemId): ?Item
    {
        $item = Item::find($itemId);

        if (is_null($item)) {
            return null;
        }

        $craftingType = in_array($item->type, ItemType::validWeapons(), true) ? $item->type : $item->crafting_type;

        $skill = $this->getCraftingSkillForAutomation($character, $craftingType);

        if (is_null($skill)) {
            return null;
        }

        return $this->buildCraftableItemsQuery($skill, $craftingType)
            ->where('id', $itemId)
            ->first();
    }

    /**
     * Resolve every currently craftable item among the requested item ids, keyed by item id, in one bounded operation.
     *
     * @param Character $character
     * @param array $itemIds
     * @return SupportCollection
     */
    public function findCraftableItemsForAutomation(Character $character, array $itemIds): SupportCollection
    {
        $uniqueItemIds = array_values(array_unique($itemIds));

        if (empty($uniqueItemIds)) {
            return collect();
        }

        $skillsByGroup = $this->resolveCraftingSkillsForGroups($character, CraftingSkillGroup::cases());

        return Item::with(['itemPrefix', 'itemSuffix', 'appliedHolyStacks', 'itemSkillProgressions'])
            ->whereIn('id', $uniqueItemIds)
            ->where('can_craft', true)
            ->whereNull('item_prefix_id')
            ->whereNull('item_suffix_id')
            ->doesntHave('appliedHolyStacks')
            ->doesntHave('sockets')
            ->get()
            ->filter(fn (Item $item): bool => $this->itemIsCraftableWithResolvedSkills($item, $skillsByGroup))
            ->keyBy('id');
    }

    /**
     * Determine whether an item's Crafting skill group has a resolved skill that meets its level requirement.
     *
     * @param Item $item
     * @param SupportCollection $skillsByGroup
     * @return bool
     */
    private function itemIsCraftableWithResolvedSkills(Item $item, SupportCollection $skillsByGroup): bool
    {
        $group = $this->resolveCraftingSkillGroupForItem($item);
        $skill = is_null($group) ? null : $skillsByGroup->get($group->value);

        return ! is_null($skill) && $item->skill_level_required <= $skill->level;
    }

    /**
     * Resolve the Crafting skill group that owns an item's crafting discipline, or null when it has none.
     *
     * @param Item $item
     * @return CraftingSkillGroup|null
     */
    private function resolveCraftingSkillGroupForItem(Item $item): ?CraftingSkillGroup
    {
        if (in_array($item->type, ItemType::validWeapons(), true)) {
            return CraftingSkillGroup::WEAPON;
        }

        return match ($item->crafting_type) {
            'weapon' => CraftingSkillGroup::WEAPON,
            'armour' => CraftingSkillGroup::ARMOUR,
            'ring' => CraftingSkillGroup::RING,
            'spell' => CraftingSkillGroup::SPELL,
            default => null,
        };
    }

    /**
     * Start the character's crafting timeout, adjusted for their class and the item.
     *
     * @param Character $character
     * @param Item $item
     * @return void
     */
    private function handleCraftingTimeOut(Character $character, Item $item): void
    {
        $craftingTimeOut = null;

        if ($character->classType()->isBlacksmith() && $this->isBlacksmithItem($item)) {
            ServerMessageHandler::sendBasicMessage($character->user, 'As a Blacksmith, your crafting timeout is reduced by 25% for weapons (including rings) and armour.');

            $craftingTimeOut = ceil(10 - 10 * 0.25);
        }

        if ($character->classType()->isBlacksmith() && $this->isSpell($item)) {
            ServerMessageHandler::sendBasicMessage($character->user, 'As a Blacksmith, your crafting timeout is increased by 25% for spell crafting.');

            $craftingTimeOut = ceil(10 + 10 * 0.25);
        }

        if ($character->classType()->isArcaneAlchemist() && $this->isSpell($item)) {
            ServerMessageHandler::sendBasicMessage($character->user, 'As a Arcane Alchemist, your crafting timeout is reduced by 15% for spell crafting.');

            $craftingTimeOut = ceil(10 - 10 * 0.15);
        }

        event(new CraftedItemTimeOutEvent($character, null, $craftingTimeOut));
    }

    /**
     * Return the character's class-adjusted Gold cost to craft the item.
     *
     * @param Character $character
     * @param Item $item
     * @return int
     */
    private function getItemCost(Character $character, Item $item): int
    {
        $cost = $item->cost;

        if ($character->classType()->isMerchant()) {
            $cost = floor($cost - $cost * 0.30);
        }

        if ($character->classType()->isBlacksmith() && $this->isBlacksmithItem($item)) {
            $cost = floor($cost - $cost * 0.25);
        }

        if ($character->classType()->isArcaneAlchemist() && $this->isSpell($item)) {
            $cost = floor($cost - $cost * 0.15);
        }

        return $cost;
    }

    /**
     * Determine whether the item is a weapon, ring or armour, the items a Blacksmith crafts faster and cheaper.
     *
     * @param Item $item
     * @return bool
     */
    private function isBlacksmithItem(Item $item): bool
    {
        $blacksmithWeaponTypes = [
            ItemType::WEAPON->value, ItemType::STAVE->value, ItemType::HAMMER->value, ItemType::BOW->value,
            ItemType::GUN->value, ItemType::MACE->value, ItemType::FAN->value, ItemType::SCRATCH_AWL->value,
            ItemType::RING->value, ItemType::SWORD->value, ItemType::CENSOR->value, ItemType::CLAW->value,
            ItemType::WAND->value,
        ];

        return in_array($item->type, $blacksmithWeaponTypes, true) || ArmourType::tryFrom($item->type) !== null;
    }

    /**
     * Determine whether the item is a healing or damage spell.
     *
     * @param Item $item
     * @return bool
     */
    private function isSpell(Item $item): bool
    {
        return in_array($item->type, [ItemType::SPELL_HEALING->value, ItemType::SPELL_DAMAGE->value], true);
    }

    /**
     * Attempt to craft and pick up the item, applying the skill checks, Gold cost and XP.
     *
     * @param Character $character
     * @param Skill $skill
     * @param Item $item
     * @return bool
     */
    private function attemptToCraftItem(Character $character, Skill $skill, Item $item): bool
    {
        if ($skill->level < $item->skill_level_required) {
            ServerMessageHandler::handleMessage($character->user, CraftingMessageTypes::TO_HARD_TO_CRAFT);

            return false;
        }

        if ($skill->level > $item->skill_level_trivial) {
            ServerMessageHandler::handleMessage($character->user, CraftingMessageTypes::TO_EASY_TO_CRAFT);

            $this->pickUpItem($character, $item, $skill, true);

            return true;
        }

        $characterRoll = $this->skillCheckService->characterRoll($skill);
        $dcCheck = $this->skillCheckService->getDCCheck($skill, 0);

        if ($dcCheck < $characterRoll) {
            $this->pickUpItem($character, $item, $skill);

            return true;
        }

        ServerMessageHandler::handleMessage($character->user, CraftingMessageTypes::FAILED_TO_CRAFT, $item->name);

        $this->updateCharacterGold($character, $item);

        return false;
    }

    /**
     * Fetch the character's crafting skill for the requested crafting type.
     *
     * @param Character $character
     * @param string|array $craftingType
     * @return Skill
     */
    private function fetchCraftingSkill(Character $character, string|array $craftingType): Skill
    {
        $gameSkill = GameSkill::where('name', ucfirst($this->resolveCraftingSkillType($craftingType)).' Crafting')->first();

        return Skill::where('game_skill_id', $gameSkill->id)->where('character_id', $character->id)->first();
    }

    /**
     * Return the cost-reduced items the character can craft for the requested crafting type(s).
     *
     * @param Character $character
     * @param Skill $skill
     * @param string|array $craftingType
     * @param bool $merchantMessage
     * @return SupportCollection
     */
    private function getItems(Character $character, Skill $skill, string|array $craftingType, bool $merchantMessage = true): SupportCollection
    {
        $items = $this->buildCraftableItemsQuery($skill, $craftingType)
            ->orderBy('skill_level_required', 'asc')
            ->get();

        return $this->itemListCostTransformerService->reduceCostOfCraftingItems($character, $items, $merchantMessage);
    }

    /**
     * Resolve the cheapest currently craftable weapon across every weapon subtype, breaking cost ties by the lower id.
     *
     * @param Skill $skill
     * @return Item|null
     */
    public function findInexpensiveCraftableWeaponForAutomation(Skill $skill): ?Item
    {
        return $this->baseCraftableItemsQuery($skill)
            ->whereIn('type', ItemType::validWeapons())
            ->orderBy('cost')
            ->orderBy('id')
            ->first();
    }

    /**
     * Build the shared craftable-items base query for a character's skill.
     *
     * @param Skill $skill
     * @return Builder
     */
    private function baseCraftableItemsQuery(Skill $skill): Builder
    {
        return Item::with(['itemPrefix', 'itemSuffix', 'appliedHolyStacks', 'itemSkillProgressions'])
            ->where('can_craft', true)
            ->where('skill_level_required', '<=', $skill->level)
            ->whereNull('item_prefix_id')
            ->whereNull('item_suffix_id')
            ->doesntHave('appliedHolyStacks')
            ->doesntHave('sockets');
    }

    /**
     * Build the craftable-items query for a character's skill and the requested crafting type(s).
     *
     * @param Skill $skill
     * @param string|array $craftingType
     * @return Builder
     */
    private function buildCraftableItemsQuery(Skill $skill, string|array $craftingType): Builder
    {
        $twoHandedWeapons = [ItemType::BOW->value, ItemType::HAMMER->value, ItemType::STAVE->value];
        $craftingTypes = ['armour', 'ring', 'spell'];

        $query = $this->baseCraftableItemsQuery($skill);

        $craftingTypeArray = is_array($craftingType) ? $craftingType : [$craftingType];

        if (! empty(array_intersect($craftingTypeArray, $twoHandedWeapons))) {
            $query->whereIn('default_position', array_map('strtolower', $craftingTypeArray));

            return $query;
        }

        if (! empty(array_intersect($craftingTypeArray, $craftingTypes))) {
            $query->whereIn('crafting_type', array_map('strtolower', $craftingTypeArray));

            return $query;
        }

        $query->whereIn('type', array_map('strtolower', $craftingTypeArray));

        return $query;
    }

    /**
     * Hand the crafted item to an NPC task or event goal when one takes it, otherwise pick it up into the inventory.
     *
     * @param Character $character
     * @param Item $item
     * @param Skill $skill
     * @param bool $tooEasy
     * @param bool $updateGoldCost
     * @return void
     */
    public function pickUpItem(Character $character, Item $item, Skill $skill, bool $tooEasy = false, bool $updateGoldCost = true): void
    {
        if ($this->craftForNpc && $this->handleCraftingForNpc($character, $item, $skill, $tooEasy, $updateGoldCost)) {
            return;
        }

        if ($this->craftForEvent && $this->handleCraftingForEvent($character, $item, $skill, $tooEasy, $updateGoldCost)) {
            return;
        }

        if (! $this->attemptToPickUpItem($character, $item)) {
            return;
        }

        $this->awardCraftedItem($character, $item, $skill, $tooEasy, $updateGoldCost);
    }

    /**
     * Give the crafting XP for a non-trivial craft and charge the Gold cost when it applies.
     *
     * @param Character $character
     * @param Item $item
     * @param Skill $skill
     * @param bool $tooEasy
     * @param bool $updateGoldCost
     * @return void
     */
    private function awardCraftedItem(Character $character, Item $item, Skill $skill, bool $tooEasy, bool $updateGoldCost): void
    {
        if (! $tooEasy) {
            $this->skillService->assignXpToCraftingSkill($character->map->gameMap, $skill);
        }

        if ($updateGoldCost) {
            $this->updateCharacterGold($character, $item);
        }
    }

    /**
     * Hand the crafted item to an active NPC faction loyalty crafting task, returning whether it was taken.
     *
     * @param Character $character
     * @param Item $item
     * @param Skill $skill
     * @param bool $tooEasy
     * @param bool $updateGoldCost
     * @return bool
     */
    private function handleCraftingForNpc(Character $character, Item $item, Skill $skill, bool $tooEasy, bool $updateGoldCost): bool
    {
        $this->updateCraftingTasksForFactionLoyalty->handleCraftingTask($character, $item);

        if (! $this->updateCraftingTasksForFactionLoyalty->handedOverItem()) {
            return false;
        }

        $this->awardCraftedItem($character, $item, $skill, $tooEasy, $updateGoldCost);

        event(new FactionLoyaltyUpdate($character->user, $this->factionLoyaltyService->getLoyaltyInfoForPlane($character)));

        return true;
    }

    /**
     * Hand the crafted item to an active global event crafting goal, returning whether it was taken.
     *
     * @param Character $character
     * @param Item $item
     * @param Skill $skill
     * @param bool $tooEasy
     * @param bool $updateGoldCost
     * @return bool
     */
    private function handleCraftingForEvent(Character $character, Item $item, Skill $skill, bool $tooEasy, bool $updateGoldCost): bool
    {
        $this->handleUpdatingCraftingGlobalEventGoal->handleUpdatingCraftingGlobalEventGoal($character, $item);

        if (! $this->handleUpdatingCraftingGlobalEventGoal->handedOverItem()) {
            return false;
        }

        $this->awardCraftedItem($character, $item, $skill, $tooEasy, $updateGoldCost);

        return true;
    }

    /**
     * Pick the crafted item up into the character's inventory, returning false when the inventory is full.
     *
     * @param Character $character
     * @param Item $item
     * @return bool
     */
    private function attemptToPickUpItem(Character $character, Item $item): bool
    {
        $this->lastCraftedInventorySlotId = null;

        if ($character->isInventoryFull()) {
            ServerMessageHandler::handleMessage($character->user, CharacterMessageTypes::INVENTORY_IS_FULL);

            return false;
        }

        $slot = $character->inventory->slots()->create([
            'item_id' => $item->id,
            'inventory_id' => $character->inventory->id,
        ]);

        $this->lastCraftedInventorySlotId = $slot->id;

        event(new UpdateCharacterInventoryCountEvent($character));

        ServerMessageHandler::handleMessage($character->user, CraftingMessageTypes::CRAFTED, $item->name, $slot->id);

        return true;
    }
}
