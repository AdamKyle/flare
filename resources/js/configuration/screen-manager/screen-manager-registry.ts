import { ComponentType } from 'react';

import { Screens } from './screen-manager-constants';
import { AppScreenPropsMap, AppScreenName } from './screen-manager-props';
import { MonsterStatSection } from '../../game/components/actions/partials/monster-stat-section/monster-stat-section';
import AnnouncementDetails from '../../game/components/announcements/announcement-details';
import Announcements from '../../game/components/announcements/announcements';
import CharacterSheet from '../../game/components/character-sheet/character-sheet';
import ManageClassSpecialtiesScreen from '../../game/components/character-sheet/class-ranks/screens/manage-class-specialties-screen';
import CharacterAttackTypeBreakdown from '../../game/components/character-sheet/partials/character-attack-details/character-attack-type-breakdown';
import CharacterStatTypeBreakDown from '../../game/components/character-sheet/partials/character-stat-types/character-stat-type-breakdown';
import CharacterClassRanksScreen from '../../game/components/character-sheet/screens/character-class-ranks-screen';
import CharacterReincarnationScreen from '../../game/components/character-sheet/screens/character-reincarnation-screen';
import CharacterSkillsScreen from '../../game/components/character-sheet/screens/character-skills-screen';
import Donations from '../../game/components/donations/dontations';
import GoblinShopScreen from '../../game/components/goblin-shop/goblin-shop-screen';
import GuideQuest from '../../game/components/guide-quests/guide-quest';
import Market from '../../game/components/market/market';
import CharacterInventory from '../../game/components/partials/character-inventory';
import QuestDetailScreen from '../../game/components/quests/quest-detail-screen';
import QuestLogScreen from '../../game/components/quests/quest-log-screen';
import ShopScreen from '../../game/components/shop/shop-screen';

export const appScreenRegistry: {
  [K in AppScreenName]: ComponentType<AppScreenPropsMap[K]>;
} = {
  [Screens.CHARACTER_SHEET]: CharacterSheet,
  [Screens.SHOP]: ShopScreen,
  [Screens.MARKET]: Market,
  [Screens.GOBLIN_SHOP]: GoblinShopScreen,
  [Screens.CHARACTER_INVENTORY]: CharacterInventory,
  [Screens.MONSTER_DETAILS]: MonsterStatSection,
  [Screens.ANNOUNCEMENTS]: Announcements,
  [Screens.DONATIONS]: Donations,
  [Screens.GUIDE_QUESTS]: GuideQuest,
  [Screens.ANNOUNCEMENT_DETAILS]: AnnouncementDetails,
  [Screens.CHARACTER_STAT_DETAILS]: CharacterStatTypeBreakDown,
  [Screens.CHARACTER_ATTACK_DETAILS]: CharacterAttackTypeBreakdown,
  [Screens.CHARACTER_SKILLS]: CharacterSkillsScreen,
  [Screens.CHARACTER_CLASS_RANKS]: CharacterClassRanksScreen,
  [Screens.CHARACTER_REINCARNATION]: CharacterReincarnationScreen,
  [Screens.QUEST_LOG]: QuestLogScreen,
  [Screens.QUEST_DETAIL]: QuestDetailScreen,
  [Screens.CLASS_SPECIALTIES]: ManageClassSpecialtiesScreen,
};
