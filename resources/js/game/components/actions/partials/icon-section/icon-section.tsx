import clsx from 'clsx';
import React, { ReactNode } from 'react';

import CharacterActiveBoonIndicator from './character-active-boon-indicator';
import { useCharacterActiveBoonStatus } from './hooks/use-character-active-boon-status';
import { useGuideQuestData } from '../../../guide-quests/hooks/use-guide-quest-data';
import { useManageGuideCardVisibility } from '../../../guide-quests/hooks/use-manage-guide-card-visibility';
import { resolveGuideCardQuest } from '../../../guide-quests/utils/resolve-guide-card-quest';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { useManageQuestLogVisibility } from '../../../quests/hooks/use-manage-quest-log-visibility';
import { useManageCharacterCardVisibility } from '../floating-cards/character-details/hooks/use-manage-character-card-visibility';
import { useManageCraftingCardVisibility } from '../floating-cards/crafting-section/hooks/use-manage-crafting-card-visibility';
import { useManageMapSectionVisibility } from '../floating-cards/map-section/hooks/use-manage-map-section-visibility';
import { useManageShopVisibility } from '../floating-cards/map-section/hooks/use-manage-shop-visibility';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import IconButton from 'ui/buttons/icon-button';
import IconContainer from 'ui/icon-container/icon-container';

export const IconSection = (): ReactNode => {
  const { openCharacterCard, showCharacterCard } =
    useManageCharacterCardVisibility();

  const { openCraftingCard } = useManageCraftingCardVisibility();

  const { openMapCard } = useManageMapSectionVisibility();

  const { openShop } = useManageShopVisibility();

  const { openQuestLog } = useManageQuestLogVisibility();

  const { has_active_boons: hasActiveBoons } = useCharacterActiveBoonStatus();

  const { data } = useGuideQuestData();

  const {
    is_open: isGuideCardOpen,
    is_guide_available: isGuideAvailable,
    toggleGuideCard,
  } = useManageGuideCardVisibility();

  const guideCardQuest = resolveGuideCardQuest(data);
  const isGuideReady = guideCardQuest?.can_hand_in ?? false;
  const guideQuestName = guideCardQuest?.quest.name ?? '';
  const guideLabel = isGuideReady ? 'Hand in guide quest' : 'Guide Quest';
  const guideAriaLabel = isGuideReady
    ? `Guide Quest, ${guideQuestName}, ready to hand in`
    : `Guide Quest, ${guideQuestName}`;
  const guideIconClass = clsx('text-sm', {
    'fas fa-check-circle animate-pulse motion-reduce:animate-none':
      isGuideReady,
    'ra ra-scroll-unfurled': !isGuideReady,
  });

  const renderGuideQuestButton = (): ReactNode => {
    if (!isGuideAvailable) {
      return null;
    }

    return (
      <IconButton
        label={guideLabel}
        icon={<i className={guideIconClass} aria-hidden="true"></i>}
        variant={ButtonVariant.SUCCESS}
        on_click={toggleGuideCard}
        additional_css="w-full lg:w-auto"
        aria_label={guideAriaLabel}
        aria_pressed={isGuideCardOpen}
      />
    );
  };

  return (
    <IconContainer>
      <IconButton
        label="Character"
        icon={<i className="ra ra-player text-sm" aria-hidden="true"></i>}
        variant={ButtonVariant.PRIMARY}
        on_click={openCharacterCard}
        additional_css="w-full lg:w-auto"
        status_indicator={
          <CharacterActiveBoonIndicator active={hasActiveBoons} />
        }
        data_guide_target={GuideTargets.CHARACTER_OPEN}
        data_guide_target_complete={showCharacterCard}
      />
      <IconButton
        label="Craft"
        icon={<i className="ra ra-anvil text-sm" aria-hidden="true"></i>}
        variant={ButtonVariant.PRIMARY}
        on_click={openCraftingCard}
        additional_css="w-full lg:w-auto"
      />
      <IconButton
        label="Quests"
        icon={<i className="far fa-comments text-sm" aria-hidden="true"></i>}
        variant={ButtonVariant.PRIMARY}
        on_click={openQuestLog}
        additional_css="w-full lg:w-auto"
      />
      <IconButton
        label="Map"
        icon={<i className="ra ra-compass text-sm" aria-hidden="true"></i>}
        variant={ButtonVariant.PRIMARY}
        on_click={openMapCard}
        additional_css="w-full lg:w-auto"
        data_guide_target={GuideTargets.MAP_OPEN}
      />
      <IconButton
        label="Shop"
        icon={<i className="fas fa-store text-sm" aria-hidden="true"></i>}
        variant={ButtonVariant.PRIMARY}
        on_click={openShop}
        additional_css="w-full lg:w-auto"
      />
      {renderGuideQuestButton()}
    </IconContainer>
  );
};
