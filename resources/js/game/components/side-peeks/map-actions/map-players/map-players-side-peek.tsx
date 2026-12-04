import React, { ReactNode } from 'react';

import MapPlayersList from './components/map-players-list';
import MapPlayersViewerCard from './components/map-players-viewer-card';
import MapPlayersSidePeekProps from './types/map-players-side-peek-props';
import { useEmitCharacterPosition } from '../../../map-section/hooks/use-emit-character-position';

import { useGameData } from 'game-data/hooks/use-game-data';

import Separator from 'ui/separator/separator';

const MapPlayersSidePeek = ({
  x_position: xPosition,
  y_position: yPosition,
}: MapPlayersSidePeekProps): ReactNode => {
  const { gameData } = useGameData();
  const { characterPosition } = useEmitCharacterPosition({
    x: xPosition,
    y: yPosition,
  });

  const character = gameData?.character;

  if (!character) {
    return null;
  }

  return (
    <div className="flex h-full min-h-0 flex-col px-4 py-4 sm:px-5">
      <MapPlayersViewerCard
        name={character.name}
        level={character.level}
        x_position={characterPosition.x}
        y_position={characterPosition.y}
      />
      <Separator />
      <MapPlayersList
        key={character.game_map_id}
        character_id={character.id}
        game_map_id={character.game_map_id}
      />
    </div>
  );
};

export default MapPlayersSidePeek;
