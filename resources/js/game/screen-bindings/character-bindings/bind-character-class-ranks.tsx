import { Screens } from 'configuration/screen-manager/screen-manager-constants';
import { useBindScreen } from 'configuration/screen-manager/screen-manager-kit';
import { ScreenPropsOf } from 'configuration/screen-manager/screen-manager-props';

import { useManageClassRanksVisibility } from '../../components/character-sheet/hooks/use-manage-class-ranks-visibility';

const BindCharacterClassRanks = () => {
  const { showClassRanks, closeClassRanks } = useManageClassRanksVisibility();

  useBindScreen({
    when: showClassRanks,
    to: Screens.CHARACTER_CLASS_RANKS,
    props: (): ScreenPropsOf<typeof Screens.CHARACTER_CLASS_RANKS> => ({
      close_class_ranks: closeClassRanks,
    }),
    mode: 'push',
    dedupeKey: 'character-class-ranks',
  });

  return null;
};

export default BindCharacterClassRanks;
