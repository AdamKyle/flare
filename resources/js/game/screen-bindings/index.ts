import BindAnnouncementDetailsSection from './announcement-bindings/bind-announcement-details-section';
import BindAnnouncementsSection from './announcement-bindings/bind-announcements-section';
import BindCharacterAttackDetails from './character-bindings/bind-character-attack-details';
import BindCharacterClassRanks from './character-bindings/bind-character-class-ranks';
import BindCharacterInventory from './character-bindings/bind-character-inventory';
import BindCharacterReincarnation from './character-bindings/bind-character-reincarnation';
import BindCharacterSheet from './character-bindings/bind-character-sheet';
import BindCharacterSkills from './character-bindings/bind-character-skills';
import BindCharacterStatDetails from './character-bindings/bind-character-stat-details';
import BindDonationsSection from './donations-bindings/bind-donations-section';
import BindGuideQuestsSection from './guide-quest-bindings/bind-guide-quests-section';
import BindMarket from './market-bindings/bind-market';
import BindMonsterStatSection from './monster-bindings/bind-monster-stat-section';
import BindQuestLog from './quest-bindings/bind-quest-log';
import BindGoblinShop from './shop-bindings/bind-goblin-shop';
import BindShop from './shop-bindings/bind-shop';

export const gameScreenBindings = [
  BindCharacterSheet,
  BindShop,
  BindMarket,
  BindGoblinShop,
  BindCharacterInventory,
  BindCharacterStatDetails,
  BindCharacterAttackDetails,
  BindCharacterSkills,
  BindCharacterClassRanks,
  BindCharacterReincarnation,
  BindMonsterStatSection,
  BindAnnouncementsSection,
  BindAnnouncementDetailsSection,
  BindDonationsSection,
  BindGuideQuestsSection,
  BindQuestLog,
] as const;
