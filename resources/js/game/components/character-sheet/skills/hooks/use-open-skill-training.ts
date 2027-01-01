import UseOpenSkillTrainingDefinition from './definitions/use-open-skill-training-definition';
import { SidePeekComponentRegistrationEnum } from '../../../side-peeks/base/component-registration/side-peek-component-registration-enum';
import { SidePeek } from '../../../side-peeks/base/event-types/side-peek';
import { useSidePeekEmitter } from '../../../side-peeks/base/hooks/use-side-peek-emitter';

export const useOpenSkillTraining = (): UseOpenSkillTrainingDefinition => {
  const sidePeekEmitter = useSidePeekEmitter();

  const openSkillTraining = (characterId: number): void => {
    sidePeekEmitter.emit(
      SidePeek.SIDE_PEEK,
      SidePeekComponentRegistrationEnum.SKILL_TRAINING,
      {
        is_open: true,
        title: 'Skill Training',
        allow_clicking_outside: true,
        character_id: characterId,
      }
    );
  };

  return { openSkillTraining };
};
