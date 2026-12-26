import CharacterSheetDefinition from 'game-data/api-data-definitions/character/character-sheet-definition';

export default interface UseRefreshMapFromServerParams {
  characterData: CharacterSheetDefinition | null | undefined;
}
