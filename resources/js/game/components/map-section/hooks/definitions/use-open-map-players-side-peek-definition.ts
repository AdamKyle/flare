import CharacterMapPosition from '../../types/character-map-position';

export default interface UseOpenMapPlayersSidePeekDefinition {
  openMapPlayers: (
    mapName: string,
    characterPosition: CharacterMapPosition
  ) => void;
}
