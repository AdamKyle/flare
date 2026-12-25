import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import { CharacterEquippedApiUrls } from './api/enums/character-equipped-api-urls';
import useCharacterEquippedItemsApi from './api/hooks/use-character-equipped-items-api';
import { useUnequipAllApi } from './api/hooks/use-unequip-all-api';
import { InventoryPositionDefinition } from './enums/equipment-positions';
import { InventoryItemTypes } from './enums/inventory-item-types';
import EquippedSlots from './equipped-slots';
import { useOpenCharacterBackpack } from './hooks/use-open-character-backpack';
import { useOpenCharacterGemBag } from './hooks/use-open-character-gem-bag';
import { useOpenCharacterSets } from './hooks/use-open-character-sets';
import { useOpenCharacterUsableInventory } from './hooks/use-open-character-usable-inventory';
import { useOpenEquippedItemDetails } from './hooks/use-open-equipped-item-details';
import InventorySectionProps from './types/inventory-section-props';
import { inventoryIconButtons } from './utils/inventory-icon-buttons';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { useEquipmentManagementRestriction } from '../../../side-peeks/character-inventory/hooks/use-equipment-management-restriction';

import { GameDataError } from 'game-data/components/game-data-error';

import { shortenNumber } from 'game-utils/format-number';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import { MobileIconContainer } from 'ui/icon-container/mobile-icon-container';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import Separator from 'ui/separator/separator';

const InventorySection = ({
  character_id,
}: InventorySectionProps): ReactNode => {
  const { data, loading, error, refetch } = useCharacterEquippedItemsApi({
    url: CharacterEquippedApiUrls.CHARACTER_EQUIPPED,
    urlParams: {
      character: character_id,
    },
  });

  const { is_restricted } = useEquipmentManagementRestriction();

  const [unequipAllMessage, setUnequipAllMessage] = useState<string | null>(
    null
  );

  const isSetEquipped = (data?.set_name ?? null) !== null;
  const hasEquippedItems = (data?.equipped_items.length ?? 0) > 0;

  const handleUnequipAllSuccess = (successMessage: string): void => {
    setUnequipAllMessage(successMessage);
    refetch();
  };

  const {
    loading: isUnequippingAll,
    error: unequipAllError,
    unequipAll,
  } = useUnequipAllApi({
    character_id,
    on_success: handleUnequipAllSuccess,
  });

  const { openBackpack } = useOpenCharacterBackpack();
  const { openUsableInventory } = useOpenCharacterUsableInventory({
    character_id,
  });
  const { openGemBag } = useOpenCharacterGemBag({ character_id });
  const { openSets } = useOpenCharacterSets({
    character_id,
    has_equipped_items: hasEquippedItems,
    is_set_equipped: isSetEquipped,
    on_equipment_changed: refetch,
  });
  const { openEquippedItemDetails } = useOpenEquippedItemDetails({
    character_id,
    is_set_equipped: isSetEquipped,
    on_equipment_changed: refetch,
  });

  const handleOpenEmptySlot = (
    position: InventoryPositionDefinition,
    itemTypes: InventoryItemTypes[]
  ): void => {
    openBackpack({
      initial_filters: {
        item_types: itemTypes,
      },
      target_position: position,
      on_equipment_changed: refetch,
    });
  };

  const handleOpenBackpack = (): void => {
    openBackpack({ on_equipment_changed: refetch });
  };

  const handleUnequipAll = (): void => {
    setUnequipAllMessage(null);
    void unequipAll(isSetEquipped);
  };

  const handleCloseUnequipAllMessage = (): void => {
    setUnequipAllMessage(null);
  };

  const renderUnequipAllFeedback = (): ReactNode => {
    if (unequipAllError !== null) {
      return <ApiErrorAlert apiError={unequipAllError.message} />;
    }

    if (unequipAllMessage === null) {
      return null;
    }

    return (
      <Alert
        variant={AlertVariant.SUCCESS}
        closable
        on_close={handleCloseUnequipAllMessage}
      >
        {unequipAllMessage}
      </Alert>
    );
  };

  if (error) {
    return <ApiErrorAlert apiError={error.message} />;
  }

  if (loading) {
    return (
      <div className="h-96">
        <InfiniteLoader />
      </div>
    );
  }

  if (!data) {
    return <GameDataError />;
  }

  return (
    <div
      className="relative"
      data-guide-target={GuideTargets.CHARACTER_INVENTORY}
    >
      <MobileIconContainer
        icon_buttons={inventoryIconButtons({
          openBackpack: handleOpenBackpack,
          openUsableInventory,
          openGemBag,
          openSets,
        })}
      />

      <div
        className="flex justify-center"
        data-guide-target={GuideTargets.INVENTORY_EQUIPPED_ITEM}
      >
        <EquippedSlots
          equipped_items={data.equipped_items}
          on_open_item_details={openEquippedItemDetails}
          on_open_empty_slot={handleOpenEmptySlot}
        />
      </div>

      <div className={'mx-auto w-full md:w-3/5'}>
        <Separator />
        <h4 className={'text-mango-tango-700 dark:text-mango-tango-500'}>
          Basic Run Down
        </h4>

        <p className={'mt-2 mb-4 text-sm italic'}>
          Below is some basic details about your gear currently equipped.
        </p>
        <Separator />
        <div className="mt-2 mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <p className={'text-sm italic'}>
            <strong>Currently Equipped</strong>:{' '}
            <span className={'text-mango-tango-700 dark:text-mango-tango-500'}>
              {data.set_name ?? 'Inventory Items'}
            </span>
          </p>
          <Button
            label={isUnequippingAll ? 'Unequipping...' : 'Unequip All'}
            variant={ButtonVariant.DANGER}
            on_click={handleUnequipAll}
            disabled={is_restricted || isUnequippingAll || !hasEquippedItems}
            aria_busy={isUnequippingAll}
          />
        </div>
        {renderUnequipAllFeedback()}
        <Dl>
          <Dt>Weapon Damage</Dt>
          <Dd>{shortenNumber(data.weapon_damage)}</Dd>
          <Dt>Spell Damage</Dt>
          <Dd>{shortenNumber(data.spell_damage)}</Dd>
          <Dt>Total Healing Amount</Dt>
          <Dd>{shortenNumber(data.healing_amount)}</Dd>
          <Dt>Total Defence (AC)</Dt>
          <Dd>{shortenNumber(data.defence_amount)}</Dd>
        </Dl>
      </div>
    </div>
  );
};

export default InventorySection;
