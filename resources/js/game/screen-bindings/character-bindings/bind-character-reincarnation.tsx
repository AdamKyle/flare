import { Screens } from 'configuration/screen-manager/screen-manager-constants';
import { useBindScreen } from 'configuration/screen-manager/screen-manager-kit';
import { ScreenPropsOf } from 'configuration/screen-manager/screen-manager-props';

import { useManageReincarnationVisibility } from '../../components/character-sheet/hooks/use-manage-reincarnation-visibility';

const BindCharacterReincarnation = () => {
  const { showReincarnation, closeReincarnation } =
    useManageReincarnationVisibility();

  useBindScreen({
    when: showReincarnation,
    to: Screens.CHARACTER_REINCARNATION,
    props: (): ScreenPropsOf<typeof Screens.CHARACTER_REINCARNATION> => ({
      close_reincarnation: closeReincarnation,
    }),
    mode: 'push',
    dedupeKey: 'character-reincarnation',
  });

  return null;
};

export default BindCharacterReincarnation;
