import React, { ReactNode } from 'react';

import MapPlayersViewerCard from './components/map-players-viewer-card';
import MapPlayersSidePeekProps from './types/map-players-side-peek-props';
import { useEmitCharacterPosition } from '../../../map-section/hooks/use-emit-character-position';

import { useGameData } from 'game-data/hooks/use-game-data';

import Separator from 'ui/separator/separator';

const MapPlayersSidePeek = ({
  map_name: mapName,
  x_position: xPosition,
  y_position: yPosition,
}: MapPlayersSidePeekProps): ReactNode => {
  const { gameData } = useGameData();
  const { characterPosition } = useEmitCharacterPosition({
    x: xPosition,
    y: yPosition,
  });

  const character = gameData?.character;

  const renderViewerCard = (): ReactNode => {
    if (!character) {
      return null;
    }

    return (
      <MapPlayersViewerCard
        name={character.name}
        level={character.level}
        x_position={characterPosition.x}
        y_position={characterPosition.y}
      />
    );
  };

  return (
    <div className="px-4 py-4 sm:px-5">
      {renderViewerCard()}
      <Separator />
      <p className="text-gray-700 dark:text-gray-300">
        Players currently on {mapName}.
      </p>
    </div>
  );
};

export default MapPlayersSidePeek;
