import React from 'react';

import GuideQuestCard from '../../../guide-quests/components/guide-quest-card';
import { useManageGuideCardVisibility } from '../../../guide-quests/hooks/use-manage-guide-card-visibility';
import CharacterCard from '../floating-cards/character-details/character-card';
import { useManageCharacterCardVisibility } from '../floating-cards/character-details/hooks/use-manage-character-card-visibility';
import CraftingCard from '../floating-cards/crafting-section/crafting-card';
import { useManageCraftingCardVisibility } from '../floating-cards/crafting-section/hooks/use-manage-crafting-card-visibility';
import { useManageMapSectionVisibility } from '../floating-cards/map-section/hooks/use-manage-map-section-visibility';
import { useManageShopVisibility } from '../floating-cards/map-section/hooks/use-manage-shop-visibility';
import MapCard from '../floating-cards/map-section/map-card';
import ShopCard from '../floating-cards/shop-section/shop-card';

const ActionSection = () => {
  const { showCharacterCard } = useManageCharacterCardVisibility();

  const { showCraftingCard } = useManageCraftingCardVisibility();

  const { showMapCard } = useManageMapSectionVisibility();

  const { showShopCard } = useManageShopVisibility();

  const { is_visible: showGuideCard } = useManageGuideCardVisibility();

  const isOtherCardOpen =
    showCharacterCard || showCraftingCard || showMapCard || showShopCard;

  const renderGuideCard = () => {
    if (!showGuideCard) {
      return null;
    }

    return <GuideQuestCard is_compact={isOtherCardOpen} />;
  };

  const renderCharacterSheetSection = () => {
    if (!showCharacterCard) {
      return null;
    }

    return <CharacterCard />;
  };

  const renderCraftingSection = () => {
    if (!showCraftingCard) {
      return null;
    }

    return <CraftingCard />;
  };

  const renderShowMapSection = () => {
    if (!showMapCard) {
      return null;
    }

    return <MapCard />;
  };

  const renderShopSection = () => {
    if (!showShopCard) {
      return null;
    }

    return <ShopCard />;
  };

  return (
    <aside className="flex w-full flex-col items-center gap-4 p-4 md:w-auto lg:items-stretch lg:p-0">
      {renderGuideCard()}
      {renderCharacterSheetSection()}
      {renderCraftingSection()}
      {renderShowMapSection()}
      {renderShopSection()}
    </aside>
  );
};

export default ActionSection;
