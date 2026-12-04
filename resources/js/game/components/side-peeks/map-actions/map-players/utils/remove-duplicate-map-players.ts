import MapPlayerDefinition from '../../../../map-section/api/definitions/map-player-definition';

export const removeDuplicateMapPlayers = (
  players: MapPlayerDefinition[]
): MapPlayerDefinition[] => {
  const seenNames = new Set<string>();

  return players.filter((player) => {
    if (seenNames.has(player.name)) {
      return false;
    }

    seenNames.add(player.name);

    return true;
  });
};
