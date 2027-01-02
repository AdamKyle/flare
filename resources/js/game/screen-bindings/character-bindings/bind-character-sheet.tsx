import { Screens } from 'configuration/screen-manager/screen-manager-constants';
import { useBindScreen } from 'configuration/screen-manager/screen-manager-kit';
import { ScreenPropsOf } from 'configuration/screen-manager/screen-manager-props';
import { useEffect } from 'react';

import { useGuideWalkthrough } from '../../components/guide-quests/walkthrough/hooks/use-guide-walkthrough';
import { GuideTargets } from '../../components/guide-quests/walkthrough/registry/guide-targets';
import { useCharacterSheetVisibility } from '../../components/hooks/use-character-sheet-visibility';
import { useManageCharacterSheetVisibility } from '../../components/hooks/use-manage-character-sheet-visibility';

const BindCharacterSheet = () => {
  const { showCharacterSheet } = useCharacterSheetVisibility();
  const { openCharacterSheet, closeCharacterSheet } =
    useManageCharacterSheetVisibility();
  const { registerTargetPreparation } = useGuideWalkthrough();

  useEffect(
    () =>
      registerTargetPreparation(
        GuideTargets.CHARACTER_MODIFIED_STAT,
        openCharacterSheet
      ),
    [openCharacterSheet, registerTargetPreparation]
  );

  useBindScreen({
    when: showCharacterSheet,
    to: Screens.CHARACTER_SHEET,
    props: (): ScreenPropsOf<typeof Screens.CHARACTER_SHEET> => ({
      manageCharacterSheetVisibility: closeCharacterSheet,
    }),
    mode: 'push',
    dedupeKey: 'character-sheet',
  });

  return null;
};

export default BindCharacterSheet;
