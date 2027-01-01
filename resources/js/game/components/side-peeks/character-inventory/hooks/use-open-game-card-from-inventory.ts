import UseOpenGameCardFromInventoryDefinition from './definitions/use-open-game-card-from-inventory-definition';
import { useManageCraftingCardVisibility } from '../../../actions/partials/floating-cards/crafting-section/hooks/use-manage-crafting-card-visibility';
import { useManageShopVisibility } from '../../../actions/partials/floating-cards/map-section/hooks/use-manage-shop-visibility';
import { useManageCharacterInventoryVisibility } from '../../../character-sheet/hooks/use-manage-character-inventory-visibility';
import { useManageCharacterSheetVisibility } from '../../../hooks/use-manage-character-sheet-visibility';
import { useCloseSidePeekEmitter } from '../../base/hooks/use-close-side-peek-emitter';

/**
 * Floating cards live in the base game card, which is hidden while any screen
 * is stacked, so the inventory and character sheet screens close first.
 */
export const useOpenGameCardFromInventory =
  (): UseOpenGameCardFromInventoryDefinition => {
    const { closeSidePeek } = useCloseSidePeekEmitter();
    const { closeInventory } = useManageCharacterInventoryVisibility();
    const { closeCharacterSheet } = useManageCharacterSheetVisibility();
    const { openShop } = useManageShopVisibility();
    const { openCraftingCard } = useManageCraftingCardVisibility();

    const closeStackedScreens = (): void => {
      closeSidePeek();
      closeInventory();
      closeCharacterSheet();
    };

    return {
      openShopCard: () => {
        closeStackedScreens();
        openShop();
      },
      openCraftingCard: () => {
        closeStackedScreens();
        openCraftingCard();
      },
    };
  };
