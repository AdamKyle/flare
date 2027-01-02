import { useEventSystem } from 'event-system/hooks/use-event-system';
import { useCallback } from 'react';

import UseCharacterSheetVisibilityDefinition from './definitions/use-character-sheet-visibility-definition';
import { CharacterSheet } from '../character-sheet/event-types/character-sheet';

export const useManageCharacterSheetVisibility =
  (): UseCharacterSheetVisibilityDefinition => {
    const eventSystem = useEventSystem();

    const manageCharacterSheetEmitter = eventSystem.fetchOrCreateEventEmitter<{
      [key: string]: boolean;
    }>(CharacterSheet.OPEN_CHARACTER_SHEET);

    const openCharacterSheet = useCallback(() => {
      manageCharacterSheetEmitter.emit(
        CharacterSheet.OPEN_CHARACTER_SHEET,
        true
      );
    }, [manageCharacterSheetEmitter]);

    const closeCharacterSheet = () => {
      manageCharacterSheetEmitter.emit(
        CharacterSheet.OPEN_CHARACTER_SHEET,
        false
      );
    };

    return {
      openCharacterSheet,
      closeCharacterSheet,
    };
  };
