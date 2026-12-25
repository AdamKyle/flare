import { useCallback, useState } from 'react';

import UseUsableItemUseActionsDefinition from './definitions/use-usable-item-use-actions-definition';
import UseUsableItemUseActionsParams from './definitions/use-usable-item-use-actions-params';
import { useUseAlchemyItemApi } from '../api/hooks/use-use-alchemy-item-api';
import { useUseManyAlchemyItemsApi } from '../api/hooks/use-use-many-alchemy-items-api';
import { UsableItemUseSource } from '../enums/usable-item-use-source';

export const useUsableItemUseActions = ({
  character_id: characterId,
  on_success: onSuccess,
}: UseUsableItemUseActionsParams): UseUsableItemUseActionsDefinition => {
  const [mutationSource, setMutationSource] =
    useState<UsableItemUseSource | null>(null);
  const [actingSlotId, setActingSlotId] = useState<number | null>(null);

  const handleUseSuccess = useCallback((): void => {
    onSuccess(mutationSource);
    setMutationSource(null);
  }, [mutationSource, onSuccess]);

  const {
    using,
    error: useError,
    successMessage,
    useAlchemyItem: submitAlchemyItemUse,
  } = useUseAlchemyItemApi({
    characterId,
    onSuccess: handleUseSuccess,
  });

  const {
    using: usingMany,
    error: useManyError,
    useManyItems: submitManyItemsUse,
  } = useUseManyAlchemyItemsApi({
    characterId,
    onSuccess: handleUseSuccess,
  });

  const submitUseOne = useCallback(
    (slotId: number, source: UsableItemUseSource): void => {
      setActingSlotId(slotId);
      setMutationSource(source);
      void submitAlchemyItemUse(slotId, false);
    },
    [submitAlchemyItemUse]
  );

  const submitUseAll = useCallback(
    (slotId: number, source: UsableItemUseSource): void => {
      setActingSlotId(slotId);
      setMutationSource(source);
      void submitAlchemyItemUse(slotId, true);
    },
    [submitAlchemyItemUse]
  );

  const submitUseQuantity = useCallback(
    (slotId: number, quantity: number, source: UsableItemUseSource): void => {
      setActingSlotId(slotId);
      setMutationSource(source);
      void submitManyItemsUse(Array(quantity).fill(slotId));
    },
    [submitManyItemsUse]
  );

  const isMutating = using || usingMany;

  return {
    isMutating,
    usingSlotId: isMutating ? actingSlotId : null,
    error: useError ?? useManyError,
    successMessage,
    submitUseOne,
    submitUseAll,
    submitUseQuantity,
  };
};
