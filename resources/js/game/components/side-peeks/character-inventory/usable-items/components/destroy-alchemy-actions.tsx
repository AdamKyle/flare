import React, { ReactNode, useState } from 'react';

import DestroyAlchemyActionsProps from './types/destroy-alchemy-actions-props';
import DangerConfirmAction from '../../components/danger-confirm-action';
import { useDestroyAlchemyItemsApi } from '../api/hooks/use-destroy-alchemy-items-api';

const DestroyAlchemyActions = ({
  character_id,
  slot_id,
  item_name,
  on_destroyed,
}: DestroyAlchemyActionsProps): ReactNode => {
  const [confirmationKey, setConfirmationKey] = useState(0);

  const handleDestroyed = (successMessage: string): void => {
    setConfirmationKey((previousKey) => previousKey + 1);
    on_destroyed(successMessage);
  };

  const { loading, error, destroyAlchemyItems } = useDestroyAlchemyItemsApi({
    character_id,
    on_success: handleDestroyed,
  });

  const isDestroyingAll = slot_id === null;
  const buttonLabel = isDestroyingAll ? 'Destroy All' : 'Destroy';
  const warning = isDestroyingAll
    ? 'Every item in your Alchemy Bag will be destroyed, except Compensation Caches. You cannot undo this action.'
    : `All of ${item_name ?? 'this item'} in this stack will be destroyed. You cannot undo this action.`;
  const errorMessage = error === null ? null : error.message;

  const handleConfirm = (): void => {
    void destroyAlchemyItems(slot_id);
  };

  return (
    <DangerConfirmAction
      key={confirmationKey}
      button_label={buttonLabel}
      warning={warning}
      is_loading={loading}
      error_message={errorMessage}
      on_confirm={handleConfirm}
    />
  );
};

export default DestroyAlchemyActions;
