import React, { ReactNode } from 'react';

import CharacterReincarnation from '../character-reincarnation';
import CharacterReincarnationScreenProps from './types/character-reincarnation-screen-props';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import Card from 'ui/cards/card';
import ContainerWithTitle from 'ui/container/container-with-title';

const CharacterReincarnationScreen = ({
  close_reincarnation,
}: CharacterReincarnationScreenProps): ReactNode => {
  const { gameData } = useGameData();

  const characterData = gameData?.character;

  if (!characterData) {
    return <GameDataError />;
  }

  return (
    <ContainerWithTitle
      manageSectionVisibility={close_reincarnation}
      title={`${characterData.name} Reincarnation`}
    >
      <Card>
        <CharacterReincarnation
          reincarnation_info={characterData.reincarnation_info.data}
        />
      </Card>
    </ContainerWithTitle>
  );
};

export default CharacterReincarnationScreen;
