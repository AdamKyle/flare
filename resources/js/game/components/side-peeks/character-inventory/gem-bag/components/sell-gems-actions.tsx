import React, { ReactNode, useState } from 'react';

import SellGemsActionsProps from './types/sell-gems-actions-props';
import DangerConfirmAction from '../../components/danger-confirm-action';
import { useSellGemsApi } from '../api/hooks/use-sell-gems-api';

const SellGemsActions = ({
  character_id,
  gem_bag_slot_id,
  gem_name,
  on_sold,
}: SellGemsActionsProps): ReactNode => {
  const [confirmationKey, setConfirmationKey] = useState(0);

  const handleSold = (successMessage: string): void => {
    setConfirmationKey((previousKey) => previousKey + 1);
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
  const errorMessage = error === null ? null : error.message;

  const handleConfirm = (): void => {
    void sellGems(gem_bag_slot_id);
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

export default SellGemsActions;
