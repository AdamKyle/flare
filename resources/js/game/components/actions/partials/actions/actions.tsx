import clsx from 'clsx';
import React, { ReactNode } from 'react';

import ActionSection from './action-section';
import { useIsMobile } from './hooks/use-is-mobile';
import NavigationActionsComponent from './navigation-actions';
import ActionsProps from './types/actions-props';
import FactionLoyaltyProvider from '../../../factions/providers/faction-loyalty-provider';
import { useManageGuideCardVisibility } from '../../../guide-quests/hooks/use-manage-guide-card-visibility';
import { useManageCharacterCardVisibility } from '../floating-cards/character-details/hooks/use-manage-character-card-visibility';
import { useManageCraftingCardVisibility } from '../floating-cards/crafting-section/hooks/use-manage-crafting-card-visibility';
import BatchCraftingStatusProvider from '../floating-cards/crafting-section/sections/batch-crafting/providers/batch-crafting-status-provider';
import { useManageMapSectionVisibility } from '../floating-cards/map-section/hooks/use-manage-map-section-visibility';
import { useManageShopVisibility } from '../floating-cards/map-section/hooks/use-manage-shop-visibility';
import MonsterActions from '../monster-section/monster-actions';

import Card from 'ui/cards/card';

const Actions = (props: ActionsProps): ReactNode => {
  const { isMobile } = useIsMobile();
  const { showMonsterStats } = props;

  const { showCharacterCard } = useManageCharacterCardVisibility();
  const { showCraftingCard } = useManageCraftingCardVisibility();
  const { showMapCard } = useManageMapSectionVisibility();
  const { showShopCard } = useManageShopVisibility();
  const { is_visible: showGuideCard } = useManageGuideCardVisibility();

  const isShowingSideSection =
    showGuideCard ||
    showCharacterCard ||
    showCraftingCard ||
    showMapCard ||
    showShopCard;

  const renderActionSection = () => {
    if (isMobile && isShowingSideSection) {
      return null;
    }

    return (
      <MonsterActions
        is_showing_side_section={isShowingSideSection}
        show_monster_section={showMonsterStats}
      />
    );
  };

  return (
    <BatchCraftingStatusProvider>
      <FactionLoyaltyProvider>
        <div className="mx-auto my-4 w-full lg:w-[min(100%-2rem,90rem)]">
          <Card>
            <div
              className={clsx('grid grid-cols-1 items-start gap-4 p-4', {
                'lg:[grid-template-columns:max-content_minmax(0,1fr)]':
                  !isShowingSideSection,
                'lg:[grid-template-columns:max-content_minmax(0,1fr)_clamp(24rem,30vw,36rem)]':
                  isShowingSideSection,
              })}
            >
              <aside className="mx-auto flex justify-between pb-2 lg:flex-col lg:space-y-2 lg:pb-0">
                <NavigationActionsComponent />
              </aside>

              {renderActionSection()}

              <ActionSection />
            </div>
          </Card>
        </div>
      </FactionLoyaltyProvider>
    </BatchCraftingStatusProvider>
  );
};

export default Actions;
