import React from 'react';

import { SidePeekComponentPropsMap } from './side-peek-component-props-map';
import { SidePeekComponentRegistrationEnum } from './side-peek-component-registration-enum';
import ClassMasteryImportSidePeek from '../../../../../admin/class-masteries/components/side-peeks/class-mastery-import-side-peek';
import ClassImportSidePeek from '../../../../../admin/classes/components/side-peeks/class-import-side-peek';
import AdminGameMapDetailSidePeek from '../../../../../admin/game-maps/components/side-peeks/admin-game-map-detail-side-peek';
import GameMapCoordinateSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-coordinate-side-peek';
import GameMapFormSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-form-side-peek';
import GameMapImportSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-import-side-peek';
import GameMapKingdomSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-kingdom-side-peek';
import GameMapLocationSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-location-side-peek';
import GameMapNpcSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-npc-side-peek';
import GameMapRelatedLocationsSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-related-locations-side-peek';
import GameMapRelatedMonstersSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-related-monsters-side-peek';
import GameMapRelatedNpcsSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-related-npcs-side-peek';
import GameMapRelatedQuestItemsSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-related-quest-items-side-peek';
import GameMapRelatedQuestsSidePeek from '../../../../../admin/game-maps/components/side-peeks/game-map-related-quests-side-peek';
import AdminItemDetailSidePeek from '../../../../../admin/items/components/side-peeks/admin-item-detail-side-peek';
import ItemExportSidePeek from '../../../../../admin/items/components/side-peeks/item-export-side-peek';
import ItemFormSidePeek from '../../../../../admin/items/components/side-peeks/item-form-side-peek';
import ItemImportSidePeek from '../../../../../admin/items/components/side-peeks/item-import-side-peek';
import AdminBuildingDetailSidePeek from '../../../../../admin/kingdoms/buildings/components/side-peeks/admin-building-detail-side-peek';
import KingdomImportSidePeek from '../../../../../admin/kingdoms/shared/components/kingdom-import-side-peek';
import AdminUnitDetailSidePeek from '../../../../../admin/kingdoms/units/components/side-peeks/admin-unit-detail-side-peek';
import AdminLocationGemDetailSidePeek from '../../../../../admin/location-gems/components/side-peeks/admin-location-gem-detail-side-peek';
import AdminLocationGemRollDetailSidePeek from '../../../../../admin/location-gems/components/side-peeks/admin-location-gem-roll-detail-side-peek';
import LocationGemBulkRollResultSidePeek from '../../../../../admin/location-gems/components/side-peeks/location-gem-bulk-roll-result-side-peek';
import LocationGemImportSidePeek from '../../../../../admin/location-gems/components/side-peeks/location-gem-import-side-peek';
import AdminLocationDetailSidePeek from '../../../../../admin/locations/components/side-peeks/admin-location-detail-side-peek';
import LocationFormSidePeek from '../../../../../admin/locations/components/side-peeks/location-form-side-peek';
import LocationImportSidePeek from '../../../../../admin/locations/components/side-peeks/location-import-side-peek';
import AdminMapGemDetailSidePeek from '../../../../../admin/map-gems/components/side-peeks/admin-map-gem-detail-side-peek';
import AdminMapGemRollDetailSidePeek from '../../../../../admin/map-gems/components/side-peeks/admin-map-gem-roll-detail-side-peek';
import MapGemBulkRollResultSidePeek from '../../../../../admin/map-gems/components/side-peeks/map-gem-bulk-roll-result-side-peek';
import MapGemImportSidePeek from '../../../../../admin/map-gems/components/side-peeks/map-gem-import-side-peek';
import BugReportSidePeek from '../../../../../admin/monitoring/logs-dashboard/components/side-peeks/bug-report-side-peek';
import LogEntrySidePeek from '../../../../../admin/monitoring/logs-dashboard/components/side-peeks/log-entry-side-peek';
import AdminMonsterDetailSidePeek from '../../../../../admin/monsters/components/side-peeks/admin-monster-detail-side-peek';
import AdminNpcDetailSidePeek from '../../../../../admin/npcs/components/side-peeks/admin-npc-detail-side-peek';
import NpcFormSidePeek from '../../../../../admin/npcs/components/side-peeks/npc-form-side-peek';
import NpcImportSidePeek from '../../../../../admin/npcs/components/side-peeks/npc-import-side-peek';
import AdminPassiveSkillDetailSidePeek from '../../../../../admin/passive-skills/components/side-peeks/admin-passive-skill-detail-side-peek';
import PassiveSkillImportSidePeek from '../../../../../admin/passive-skills/components/side-peeks/passive-skill-import-side-peek';
import AdminQuestDetailSidePeek from '../../../../../admin/quests/components/side-peeks/admin-quest-detail-side-peek';
import RaceImportSidePeek from '../../../../../admin/races/components/side-peeks/race-import-side-peek';
import SkillImportSidePeek from '../../../../../admin/skills/components/side-peeks/skill-import-side-peek';
import ActivitySidePeek from '../../activity/activity-side-peek';
import BackPack from '../../character-inventory/backpack/backpack';
import EquippedItemDetails from '../../character-inventory/equipped-item/equipped-item-details';
import GemBag from '../../character-inventory/gem-bag/gem-bag';
import Sets from '../../character-inventory/sets/sets';
import UsableItems from '../../character-inventory/usable-items/usable-items';
import CraftedItem from '../../crafted-item/crafted-item';
import CharacterClassRankDetailSidePeek from '../../game-data/character-class-rank-detail-side-peek';
import CharacterClassSpecialtyDetailSidePeek from '../../game-data/character-class-specialty-detail-side-peek';
import CharacterSkillDetailSidePeek from '../../game-data/character-skill-detail-side-peek';
import ClassDetailSidePeek from '../../game-data/class-detail-side-peek';
import ClassMasteryDetailSidePeek from '../../game-data/class-mastery-detail-side-peek';
import PlayerGameMapDetailSidePeek from '../../game-data/player-game-map-detail-side-peek';
import PlayerNpcDetailSidePeek from '../../game-data/player-npc-detail-side-peek';
import RaceDetailSidePeek from '../../game-data/race-detail-side-peek';
import ItemDetails from '../../item-details/item-details';
import AllActiveGemScrollsSidePeek from '../../map-actions/all-active-gem-scrolls/all-active-gem-scrolls-side-peek';
import Conjure from '../../map-actions/conjure/conjure';
import GemProgressHistorySidePeek from '../../map-actions/gem-progress-history/gem-progress-history-side-peek';
import GemWorld from '../../map-actions/gem-world/gem-world';
import GemWorldIntroductionSidePeek from '../../map-actions/gem-world-introduction/gem-world-introduction-side-peek';
import CharacterKingdomDetails from '../../map-actions/kingdom-details/character-kingdom-details';
import LocationDetails from '../../map-actions/location-details/location-details';
import MapPlayersSidePeek from '../../map-actions/map-players/map-players-side-peek';
import SetSail from '../../map-actions/set-sail/set-sail';
import Teleport from '../../map-actions/teleport/teleport';
import Traverse from '../../map-actions/traverse/traverse';
import ServerChatItem from '../../server-chat-item/server-chat-item';
import ServerChatQuestItem from '../../server-chat-quest-item/server-chat-quest-item';
import SkillTrainingSidePeek from '../../skill-training/skill-training-side-peek';
import { SidePeekContentScrollMode } from '../enums/side-peek-content-scroll-mode';

export const SidePeekComponentRegistry: {
  [K in keyof SidePeekComponentPropsMap]: {
    component: React.ComponentType<SidePeekComponentPropsMap[K]>;
    content_scroll_mode?: SidePeekContentScrollMode;
  };
} = {
  [SidePeekComponentRegistrationEnum.BACKPACK]: {
    component: BackPack,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.GEM_BAG]: {
    component: GemBag,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.USABLE_ITEMS]: {
    component: UsableItems,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.SETS]: {
    component: Sets,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.EQUIPPED_ITEM_DETAILS]: {
    component: EquippedItemDetails,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_TELEPORT]: {
    component: Teleport,
  },
  [SidePeekComponentRegistrationEnum.LOCATION_DETAILS]: {
    component: LocationDetails,
  },
  [SidePeekComponentRegistrationEnum.CHARACTER_KINGDOM_DETAILS]: {
    component: CharacterKingdomDetails,
  },
  [SidePeekComponentRegistrationEnum.PLAYER_GAME_MAP_DETAIL]: {
    component: PlayerGameMapDetailSidePeek,
  },
  [SidePeekComponentRegistrationEnum.PLAYER_NPC_DETAIL]: {
    component: PlayerNpcDetailSidePeek,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_TRAVERSE]: {
    component: Traverse,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_SET_SAIL]: {
    component: SetSail,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_CONJURE]: {
    component: Conjure,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_GEM_WORLD]: {
    component: GemWorld,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_GEM_WORLD_INTRODUCTION]: {
    component: GemWorldIntroductionSidePeek,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_GEM_PROGRESS_HISTORY]: {
    component: GemProgressHistorySidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_ALL_ACTIVE_GEM_SCROLLS]: {
    component: AllActiveGemScrollsSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.MAP_ACTIONS_MAP_PLAYERS]: {
    component: MapPlayersSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.SERVER_CHAT_ITEM]: {
    component: ServerChatItem,
  },
  [SidePeekComponentRegistrationEnum.SERVER_CHAT_QUEST_ITEM]: {
    component: ServerChatQuestItem,
  },
  [SidePeekComponentRegistrationEnum.CRAFTED_ITEM]: {
    component: CraftedItem,
  },
  [SidePeekComponentRegistrationEnum.ITEM_DETAILS]: {
    component: ItemDetails,
  },
  [SidePeekComponentRegistrationEnum.ACTIVITY]: {
    component: ActivitySidePeek,
  },
  [SidePeekComponentRegistrationEnum.RACE_DETAIL]: {
    component: RaceDetailSidePeek,
  },
  [SidePeekComponentRegistrationEnum.CLASS_DETAIL]: {
    component: ClassDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.CLASS_MASTERY_DETAIL]: {
    component: ClassMasteryDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.CHARACTER_CLASS_RANK_DETAIL]: {
    component: CharacterClassRankDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.CHARACTER_SKILL_DETAIL]: {
    component: CharacterSkillDetailSidePeek,
  },
  [SidePeekComponentRegistrationEnum.SKILL_TRAINING]: {
    component: SkillTrainingSidePeek,
  },
  [SidePeekComponentRegistrationEnum.CHARACTER_CLASS_SPECIALTY_DETAIL]: {
    component: CharacterClassSpecialtyDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOG_ENTRY]: {
    component: LogEntrySidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_BUG_REPORT]: {
    component: BugReportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_COORDINATE]: {
    component: GameMapCoordinateSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_LOCATION]: {
    component: GameMapLocationSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_NPC]: {
    component: GameMapNpcSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_KINGDOM]: {
    component: GameMapKingdomSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_FORM]: {
    component: GameMapFormSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_IMPORT]: {
    component: GameMapImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_DETAIL]: {
    component: AdminGameMapDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_RELATED_LOCATIONS]: {
    component: GameMapRelatedLocationsSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_RELATED_NPCS]: {
    component: GameMapRelatedNpcsSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_RELATED_MONSTERS]: {
    component: GameMapRelatedMonstersSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_RELATED_QUESTS]: {
    component: GameMapRelatedQuestsSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_GAME_MAP_RELATED_QUEST_ITEMS]: {
    component: GameMapRelatedQuestItemsSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_FORM]: {
    component: LocationFormSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_IMPORT]: {
    component: LocationImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_DETAIL]: {
    component: AdminLocationDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_NPC_FORM]: {
    component: NpcFormSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_NPC_IMPORT]: {
    component: NpcImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_NPC_DETAIL]: {
    component: AdminNpcDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_ITEM_DETAIL]: {
    component: AdminItemDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_ITEM_FORM]: {
    component: ItemFormSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_ITEM_IMPORT]: {
    component: ItemImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_ITEM_EXPORT]: {
    component: ItemExportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_QUEST_DETAIL]: {
    component: AdminQuestDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_MONSTER_DETAIL]: {
    component: AdminMonsterDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_CLASS_IMPORT]: {
    component: ClassImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_RACE_IMPORT]: {
    component: RaceImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_CLASS_MASTERY_IMPORT]: {
    component: ClassMasteryImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_SKILL_IMPORT]: {
    component: SkillImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_PASSIVE_SKILL_IMPORT]: {
    component: PassiveSkillImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_PASSIVE_SKILL_DETAIL]: {
    component: AdminPassiveSkillDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_KINGDOM_IMPORT]: {
    component: KingdomImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_KINGDOM_BUILDING_DETAIL]: {
    component: AdminBuildingDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_KINGDOM_UNIT_DETAIL]: {
    component: AdminUnitDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_MAP_GEM_IMPORT]: {
    component: MapGemImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_MAP_GEM_DETAIL]: {
    component: AdminMapGemDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_MAP_GEM_BULK_ROLL_RESULT]: {
    component: MapGemBulkRollResultSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_MAP_GEM_ROLL_DETAIL]: {
    component: AdminMapGemRollDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_GEM_IMPORT]: {
    component: LocationGemImportSidePeek,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_GEM_DETAIL]: {
    component: AdminLocationGemDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_GEM_BULK_ROLL_RESULT]: {
    component: LocationGemBulkRollResultSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
  [SidePeekComponentRegistrationEnum.ADMIN_LOCATION_GEM_ROLL_DETAIL]: {
    component: AdminLocationGemRollDetailSidePeek,
    content_scroll_mode: SidePeekContentScrollMode.COMPONENT,
  },
};
