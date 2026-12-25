import { useCallback, useState } from 'react';

import UseSaveEquippedSetDefinition from './definitions/use-save-equipped-set-definition';
import UseSaveEquippedSetParams from './definitions/use-save-equipped-set-params';
import { useSaveEquippedAsSetApi } from '../api/hooks/use-save-equipped-as-set-api';

export const useSaveEquippedSet = ({
  character_id,
  has_equipped_items,
  is_set_equipped,
  on_success,
}: UseSaveEquippedSetParams): UseSaveEquippedSetDefinition => {
  const [hasSavedEquipped, setHasSavedEquipped] = useState(false);

  const handleSaveEquippedSuccess = useCallback(
    (message: string): void => {
      setHasSavedEquipped(true);
      on_success(message);
    },
    [on_success]
  );

  const { loading, error, saveEquippedAsSet } = useSaveEquippedAsSetApi({
    character_id,
    on_success: handleSaveEquippedSuccess,
  });

  const canSaveEquippedGear =
    has_equipped_items && !is_set_equipped && !hasSavedEquipped;

  return {
    can_save_equipped_gear: canSaveEquippedGear,
    is_saving: loading,
    error,
    saveEquippedAsSet,
  };
};
