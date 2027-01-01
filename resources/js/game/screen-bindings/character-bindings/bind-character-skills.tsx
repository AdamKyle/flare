import { Screens } from 'configuration/screen-manager/screen-manager-constants';
import { useBindScreen } from 'configuration/screen-manager/screen-manager-kit';
import { ScreenPropsOf } from 'configuration/screen-manager/screen-manager-props';

import { useManageSkillsVisibility } from '../../components/character-sheet/hooks/use-manage-skills-visibility';

const BindCharacterSkills = () => {
  const { showSkills, selectedSkillId, closeSkills } =
    useManageSkillsVisibility();

  useBindScreen({
    when: showSkills,
    to: Screens.CHARACTER_SKILLS,
    props: (): ScreenPropsOf<typeof Screens.CHARACTER_SKILLS> => ({
      close_skills: closeSkills,
      initial_skill_id: selectedSkillId,
    }),
    mode: 'push',
    dedupeKey: 'character-skills',
  });

  return null;
};

export default BindCharacterSkills;
