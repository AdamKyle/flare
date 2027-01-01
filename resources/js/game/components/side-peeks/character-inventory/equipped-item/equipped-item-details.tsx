import ApiErrorAlert from 'api-handler/components/api-error-alert';
import { AnimatePresence } from 'framer-motion';
import React, { ReactNode, useMemo, useState } from 'react';

import { useUnequipItemApi } from './api/hooks/use-unequip-item-api';
import ReplacementPicker from './replacement-picker';
import EquippedItemDetailsProps from './types/equipped-item-details-props';
import { useCloseSidePeekEmitter } from '../../base/hooks/use-close-side-peek-emitter';
import { useEquipmentManagementRestriction } from '../hooks/use-equipment-management-restriction';
import InventoryItem from '../inventory-item/inventory-item';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import { useSidePeekOptions } from 'ui/side-peek/options/hooks/use-side-peek-options';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const EquippedItemDetails = ({
  character_id,
  slot_id,
  position,
  item_name,
  is_set_equipped,
  on_equipment_changed,
}: EquippedItemDetailsProps): ReactNode => {
  const { is_restricted, restriction_message } =
    useEquipmentManagementRestriction();

  const [isChoosingReplacement, setIsChoosingReplacement] = useState(false);
  const [actionMessage, setActionMessage] = useState<string | null>(null);

  const { closeSidePeek } = useCloseSidePeekEmitter();

  const handleEquipmentChanged = (successMessage: string): void => {
    setIsChoosingReplacement(false);
    setActionMessage(successMessage);
    on_equipment_changed();
  };

  const handleReplacementEquipped = (): void => {
    on_equipment_changed();
    closeSidePeek();
  };

  const {
    loading: isUnequipping,
    error: unequipError,
    unequipItem,
  } = useUnequipItemApi({
    character_id,
    on_success: handleEquipmentChanged,
  });

  const hasChangedItem = actionMessage !== null;

  const footerOptions = useMemo((): SidePeekOptionDefinition[] => {
    if (isChoosingReplacement || hasChangedItem) {
      return [];
    }

    return [
      {
        id: 'replace-equipped-item',
        label: 'Replace',
        aria_label: `Replace ${item_name}`,
        variant: ButtonVariant.PRIMARY,
        disabled: is_restricted || isUnequipping,
        on_click: () => setIsChoosingReplacement(true),
      },
      {
        id: 'unequip-equipped-item',
        label: 'Unequip',
        loading_label: 'Unequipping...',
        aria_label: `Unequip ${item_name}`,
        variant: ButtonVariant.DANGER,
        disabled: is_restricted,
        loading: isUnequipping,
        on_click: () =>
          void unequipItem({
            inventory_set_equipped: is_set_equipped,
            item_to_remove: slot_id,
          }),
      },
    ];
  }, [
    isChoosingReplacement,
    hasChangedItem,
    item_name,
    is_restricted,
    isUnequipping,
    unequipItem,
    is_set_equipped,
    slot_id,
  ]);

  useSidePeekOptions(footerOptions);

  const handleCloseReplacement = (): void => {
    setIsChoosingReplacement(false);
  };

  const renderRestrictionNotice = (): ReactNode => {
    if (restriction_message === null || hasChangedItem) {
      return null;
    }

    return (
      <div className="px-4 pb-4">
        <Alert variant={AlertVariant.WARNING}>{restriction_message}</Alert>
      </div>
    );
  };

  const renderUnequipError = (): ReactNode => {
    if (unequipError === null) {
      return null;
    }

    return (
      <div className="px-4 pb-4">
        <ApiErrorAlert apiError={unequipError.message} />
      </div>
    );
  };

  const renderDetails = (): ReactNode => {
    if (hasChangedItem) {
      return (
        <div className="px-4">
          <Alert variant={AlertVariant.SUCCESS}>{actionMessage}</Alert>
          <p className="mt-4 text-sm text-gray-700 dark:text-gray-300">
            Select the slot again from your equipped gear to view what is there
            now.
          </p>
        </div>
      );
    }

    return (
      <InventoryItem
        slot_id={slot_id}
        character_id={character_id}
        on_action={on_equipment_changed}
        show_actions={false}
        show_name={false}
      />
    );
  };

  const renderReplacementPicker = (): ReactNode => {
    if (!isChoosingReplacement) {
      return null;
    }

    return (
      <ReplacementPicker
        character_id={character_id}
        target_position={position}
        target_item_name={item_name}
        is_equipment_restricted={is_restricted}
        on_close={handleCloseReplacement}
        on_equipped={handleReplacementEquipped}
      />
    );
  };

  return (
    <div className="relative flex h-full min-h-0 flex-col overflow-hidden">
      <div className="min-h-0 flex-1 overflow-y-auto py-4">
        {renderRestrictionNotice()}
        {renderUnequipError()}
        {renderDetails()}
      </div>
      <AnimatePresence mode="wait">{renderReplacementPicker()}</AnimatePresence>
    </div>
  );
};

export default EquippedItemDetails;
