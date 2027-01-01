import React, { ReactNode } from 'react';

import CharacterSkills from '../character-skills';
import CharacterSkillsScreenProps from './types/character-skills-screen-props';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import Card from 'ui/cards/card';
import ContainerWithTitle from 'ui/container/container-with-title';

const CharacterSkillsScreen = ({
  close_skills,
  initial_skill_id,
}: CharacterSkillsScreenProps): ReactNode => {
  const { gameData } = useGameData();

  const characterData = gameData?.character;

  if (!characterData) {
    return <GameDataError />;
  }

  return (
    <ContainerWithTitle
      manageSectionVisibility={close_skills}
      title={`${characterData.name} Skills`}
    >
      <Card>
        <CharacterSkills initial_skill_id={initial_skill_id} />
      </Card>
    </ContainerWithTitle>
  );
};

export default CharacterSkillsScreen;
