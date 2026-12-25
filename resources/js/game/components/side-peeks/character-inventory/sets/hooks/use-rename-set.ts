import { useCallback, useRef, useState } from 'react';

import UseRenameSetDefinition from './definitions/use-rename-set-definition';
import UseRenameSetParams from './definitions/use-rename-set-params';
import { useRenameSetApi } from '../api/hooks/use-rename-set-api';

export const useRenameSet = ({
  character_id,
  selected_set,
  set_selected_set,
  on_success,
}: UseRenameSetParams): UseRenameSetDefinition => {
  const [isRenaming, setIsRenaming] = useState(false);

  const renamedSetNameRef = useRef('');

  const handleRenameSuccess = useCallback(
    (message: string): void => {
      const renamedTo = renamedSetNameRef.current;

      setIsRenaming(false);
      set_selected_set((previousSet) =>
        previousSet === null ? null : { ...previousSet, name: renamedTo }
      );
      on_success(message);
    },
    [set_selected_set, on_success]
  );

  const { loading, error, renameSet } = useRenameSetApi({
    character_id,
    on_success: handleRenameSuccess,
  });

  const startRenaming = useCallback((): void => {
    setIsRenaming(true);
  }, []);

  const stopRenaming = useCallback((): void => {
    setIsRenaming(false);
  }, []);

  const saveSetName = (setName: string): void => {
    if (selected_set === null) {
      return;
    }

    renamedSetNameRef.current = setName;

    void renameSet({
      set_id: selected_set.set_id,
      set_name: setName,
    });
  };

  return {
    is_renaming: isRenaming,
    is_saving: loading,
    server_error: error?.message ?? null,
    startRenaming,
    stopRenaming,
    saveSetName,
  };
};
