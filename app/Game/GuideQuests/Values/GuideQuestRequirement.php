<?php

namespace App\Game\GuideQuests\Values;

enum GuideQuestRequirement: string
{
    case LEVEL = 'required_level';
    case REINCARNATION_AMOUNT = 'required_reincarnation_amount';
    case FAME_LEVEL = 'required_fame_level';
    case PLEDGED_TO_FACTION = 'must_be_pledged_to_faction';
    case ASSISTING_NPC = 'must_be_assisting_npc';
    case SPECIALTY_TYPE = 'required_specialty_type';
    case HOLY_STACKS = 'required_holy_stacks';
    case CLASS_SPECIALS_EQUIPPED = 'required_class_specials_equipped';
    case CLASS_RANK_LEVEL = 'required_class_rank_level';
    case STATS = 'required_stats';
    case GOLD = 'required_gold';
    case GOLD_DUST = 'required_gold_dust';
    case SHARDS = 'required_shards';
    case COPPER_COINS = 'required_copper_coins';
    case STR = 'required_str';
    case DEX = 'required_dex';
    case DUR = 'required_dur';
    case INT = 'required_int';
    case CHR = 'required_chr';
    case AGI = 'required_agi';
    case FOCUS = 'required_focus';
    case SKILL_LEVEL = 'required_skill_level';
    case SECONDARY_SKILL_LEVEL = 'required_secondary_skill_level';
    case SKILL_TYPE_LEVEL = 'required_skill_type_level';
    case TRAINING_XP_SACRIFICE = 'required_training_xp_sacrifice';
    case DELVE_SURVIVAL_TIME = 'required_delve_survival_time';
    case DELVE_PACK_SIZE = 'required_delve_pack_size';
    case EXPLORATION_HOURS = 'required_exploration_hours';
    case BATCH_CRAFTING_HOURS = 'required_batch_crafting_hours';
    case BATCH_CRAFTED_ITEMS = 'required_batch_crafted_items';
    case KINGDOMS = 'required_kingdoms';
    case KINGDOM_LEVEL = 'required_kingdom_level';
    case KINGDOM_BUILDING_LEVEL = 'required_kingdom_building_level';
    case KINGDOM_UNITS = 'required_kingdom_units';
    case GOLD_BARS = 'required_gold_bars';
    case PASSIVE_LEVEL = 'required_passive_level';
    case EVENT_GOAL_PARTICIPATION = 'required_event_goal_participation';
    case EVENT_GOAL_CRAFTING_PARTICIPATION = 'required_event_goal_crafting_participation';
    case EVENT_GOAL_ENCHANTING_PARTICIPATION = 'required_event_goal_enchanting_participation';
    case FACTION_LEVEL = 'required_faction_level';
    case GAME_MAP_ID = 'required_game_map_id';
    case QUEST_ID = 'required_quest_id';
    case QUEST_ITEM_ID = 'required_quest_item_id';
    case SECONDARY_QUEST_ITEM_ID = 'secondary_quest_item_id';
    case ON_GAME_MAP_NAME = 'required_to_be_on_game_map_name';

    /**
     * Map each Character currency attribute to its requirement.
     *
     * @return array
     */
    public static function currencyRequirements(): array
    {
        return [
            'gold' => self::GOLD,
            'gold_dust' => self::GOLD_DUST,
            'shards' => self::SHARDS,
            'copper_coins' => self::COPPER_COINS,
        ];
    }

    /**
     * Map each Character stat to its requirement.
     *
     * @return array
     */
    public static function statRequirements(): array
    {
        return [
            'str' => self::STR,
            'dex' => self::DEX,
            'dur' => self::DUR,
            'int' => self::INT,
            'chr' => self::CHR,
            'agi' => self::AGI,
            'focus' => self::FOCUS,
        ];
    }
}
