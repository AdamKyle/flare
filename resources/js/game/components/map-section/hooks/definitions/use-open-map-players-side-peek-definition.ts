import CharacterMapPosition from '../../types/character-map-position';

export default interface UseOpenMapPlayersSidePeekDefinition {
  openMapPlayers: (characterPosition: CharacterMapPosition) => void;
}
