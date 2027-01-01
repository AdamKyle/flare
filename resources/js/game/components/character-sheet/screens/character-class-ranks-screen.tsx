import React, { ReactNode } from 'react';

import CharacterClassRanks from '../character-class-ranks';
import CharacterClassRanksScreenProps from './types/character-class-ranks-screen-props';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import Card from 'ui/cards/card';
import ContainerWithTitle from 'ui/container/container-with-title';

const CharacterClassRanksScreen = ({
  close_class_ranks,
}: CharacterClassRanksScreenProps): ReactNode => {
  const { gameData } = useGameData();

  const characterData = gameData?.character;

  if (!characterData) {
    return <GameDataError />;
  }

  return (
    <ContainerWithTitle
      manageSectionVisibility={close_class_ranks}
      title={`${characterData.name} Class Ranks`}
    >
      <Card>
        <CharacterClassRanks />
      </Card>
    </ContainerWithTitle>
  );
};

export default CharacterClassRanksScreen;
