import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import DestroyAlchemyActionsProps from './types/destroy-alchemy-actions-props';
import { useDestroyAlchemyItemsApi } from '../api/hooks/use-destroy-alchemy-items-api';

import ActionBox from 'ui/action-boxes/action-box';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const DestroyAlchemyActions = ({
  character_id,
  slot_id,
  item_name,
  on_destroyed,
}: DestroyAlchemyActionsProps): ReactNode => {
  const [isConfirming, setIsConfirming] = useState(false);

  const handleDestroyed = (successMessage: string): void => {
    setIsConfirming(false);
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

  const handleOpenConfirmation = (): void => {
    setIsConfirming(true);
  };

  const handleCloseConfirmation = (): void => {
    setIsConfirming(false);
  };

  const handleConfirm = (): void => {
    void destroyAlchemyItems(slot_id);
  };

  const renderConfirmation = (): ReactNode => {
    if (!isConfirming) {
      return null;
    }

    return (
      <ActionBox
        variant={ActionBoxVariant.DANGER}
        on_submit={handleConfirm}
        on_close={handleCloseConfirmation}
        additional_css="my-2"
        is_loading={loading}
      >
        <h4 className="mb-2 font-bold text-rose-950 dark:text-rose-950">
          Are you sure?
        </h4>
        <p className="text-rose-800 dark:text-rose-900">{warning}</p>
      </ActionBox>
    );
  };

  const renderError = (): ReactNode => {
    if (error === null) {
      return null;
    }

    return <ApiErrorAlert apiError={error.message} />;
  };

  return (
    <div className="flex flex-col gap-2">
      <Button
        label={buttonLabel}
        variant={ButtonVariant.DANGER}
        on_click={handleOpenConfirmation}
        disabled={isConfirming}
      />
      {renderConfirmation()}
      {renderError()}
    </div>
  );
};

export default DestroyAlchemyActions;
