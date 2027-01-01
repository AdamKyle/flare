import { useEventSystem } from 'event-system/hooks/use-event-system';
import { useEffect, useState } from 'react';

import SkillsVisibilityEventDefinition from './definitions/skills-visibility-event-definition';
import UseManageSkillsVisibilityDefinition from './definitions/use-manage-skills-visibility-definition';
import { CharacterSheet } from '../event-types/character-sheet';

export const useManageSkillsVisibility =
  (): UseManageSkillsVisibilityDefinition => {
    const eventSystem = useEventSystem();

    const [showSkills, setShowSkills] = useState<boolean>(false);
    const [selectedSkillId, setSelectedSkillId] = useState<number | null>(null);

    const manageSkillsEventEmitter = eventSystem.fetchOrCreateEventEmitter<{
      [key: string]: SkillsVisibilityEventDefinition;
    }>(CharacterSheet.OPEN_SKILLS_SYSTEM);

    useEffect(() => {
      const updateVisibility = (event: SkillsVisibilityEventDefinition) => {
        setShowSkills(event.visible);
        setSelectedSkillId(event.skill_id);
      };

      manageSkillsEventEmitter.on(
        CharacterSheet.OPEN_SKILLS_SYSTEM,
        updateVisibility
      );

      return () => {
        manageSkillsEventEmitter.off(
          CharacterSheet.OPEN_SKILLS_SYSTEM,
          updateVisibility
        );
      };
    }, [manageSkillsEventEmitter]);

    const openSkills = (skillId?: number) => {
      manageSkillsEventEmitter.emit(CharacterSheet.OPEN_SKILLS_SYSTEM, {
        visible: true,
        skill_id: skillId ?? null,
      });
    };

    const closeSkills = () => {
      manageSkillsEventEmitter.emit(CharacterSheet.OPEN_SKILLS_SYSTEM, {
        visible: false,
        skill_id: null,
      });
    };

    return {
      showSkills,
      selectedSkillId,
      openSkills,
      closeSkills,
    };
  };
