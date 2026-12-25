import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode, useState } from 'react';

import SellGemsActionsProps from './types/sell-gems-actions-props';
import { useSellGemsApi } from '../api/hooks/use-sell-gems-api';

import ActionBox from 'ui/action-boxes/action-box';
import { ActionBoxVariant } from 'ui/action-boxes/enums/action-box-varient';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const SellGemsActions = ({
  character_id,
  gem_bag_slot_id,
  gem_name,
  on_sold,
}: SellGemsActionsProps): ReactNode => {
  const [isConfirming, setIsConfirming] = useState(false);

  const handleSold = (successMessage: string): void => {
    setIsConfirming(false);
    on_sold(successMessage);
  };

  const { loading, error, sellGems } = useSellGemsApi({
    character_id,
    on_success: handleSold,
  });

  const isSellingAll = gem_bag_slot_id === null;
  const buttonLabel = isSellingAll ? 'Sell All Gems' : 'Sell Gem';
  const warning = isSellingAll
    ? 'Every gem in your Gem Bag will be sold for Gold Dust, Shards and Copper Coins. You cannot undo this action.'
    : `All of ${gem_name ?? 'this gem'} in this stack will be sold for Gold Dust, Shards and Copper Coins. You cannot undo this action.`;

  const handleOpenConfirmation = (): void => {
    setIsConfirming(true);
  };

  const handleCloseConfirmation = (): void => {
    setIsConfirming(false);
  };

  const handleConfirm = (): void => {
    void sellGems(gem_bag_slot_id);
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

export default SellGemsActions;
