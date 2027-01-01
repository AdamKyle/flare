import { Screens } from 'configuration/screen-manager/screen-manager-constants';
import { useBindScreen } from 'configuration/screen-manager/screen-manager-kit';
import { ScreenPropsOf } from 'configuration/screen-manager/screen-manager-props';

import { useManageSkillsVisibility } from '../../components/character-sheet/hooks/use-manage-skills-visibility';

const BindCharacterSkills = () => {
  const { showSkills, closeSkills } = useManageSkillsVisibility();

  useBindScreen({
    when: showSkills,
    to: Screens.CHARACTER_SKILLS,
    props: (): ScreenPropsOf<typeof Screens.CHARACTER_SKILLS> => ({
      close_skills: closeSkills,
    }),
    mode: 'push',
    dedupeKey: 'character-skills',
  });

  return null;
};

export default BindCharacterSkills;
