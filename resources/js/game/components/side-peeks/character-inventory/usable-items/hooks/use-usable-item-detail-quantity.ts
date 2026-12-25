import { useCallback, useEffect, useState } from 'react';

import UseUsableItemDetailQuantityDefinition from './definitions/use-usable-item-detail-quantity-definition';
import UseUsableItemDetailQuantityParams from './definitions/use-usable-item-detail-quantity-params';

export const useUsableItemDetailQuantity = ({
  slot_id: slotId,
  legal_use_count: legalUseCount,
}: UseUsableItemDetailQuantityParams): UseUsableItemDetailQuantityDefinition => {
  const [isQuantityMode, setIsQuantityMode] = useState(false);
  const [quantity, setQuantity] = useState(1);

  const resetQuantity = useCallback((): void => {
    setIsQuantityMode(false);
    setQuantity(1);
  }, []);

  const startQuantityMode = useCallback((): void => {
    setQuantity(1);
    setIsQuantityMode(true);
  }, []);

  useEffect(() => {
    resetQuantity();
  }, [slotId, resetQuantity]);

  const changeQuantity = (value: string): void => {
    const parsedQuantity = Number(value);

    if (!Number.isFinite(parsedQuantity) || !Number.isInteger(parsedQuantity)) {
      setQuantity(1);

      return;
    }

    setQuantity(
      Math.min(Math.max(parsedQuantity, 1), Math.max(legalUseCount, 1))
    );
  };

  return {
    isQuantityMode,
    quantity,
    startQuantityMode,
    resetQuantity,
    changeQuantity,
  };
};
