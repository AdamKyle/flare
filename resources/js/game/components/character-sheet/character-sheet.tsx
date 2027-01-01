import React, { ReactNode } from 'react';

import CharacterSheetDetails from './character-sheet-details';
import { useManageCharacterInventoryVisibility } from './hooks/use-manage-character-inventory-visibility';
import { useManageClassRanksVisibility } from './hooks/use-manage-class-ranks-visibility';
import { useManageReincarnationVisibility } from './hooks/use-manage-reincarnation-visibility';
import { useManageSkillsVisibility } from './hooks/use-manage-skills-visibility';
import CharacterSheetProps from './types/character-sheet-props';

import { GameDataError } from 'game-data/components/game-data-error';
import { useGameData } from 'game-data/hooks/use-game-data';

import Card from 'ui/cards/card';
import ContainerWithTitle from 'ui/container/container-with-title';

const CharacterSheet = (props: CharacterSheetProps): ReactNode => {
  const { openReincarnation } = useManageReincarnationVisibility();
  const { openClassRanks } = useManageClassRanksVisibility();
  const { openInventory } = useManageCharacterInventoryVisibility();
  const { openSkills } = useManageSkillsVisibility();
  const { gameData } = useGameData();

  const characterData = gameData?.character;

  const handleOpenSkills = (): void => {
    openSkills();
  };

  if (!characterData) {
    return (
      <ContainerWithTitle
        manageSectionVisibility={props.manageCharacterSheetVisibility}
        title={'An error occurred'}
      >
        <Card>
          <GameDataError />
        </Card>
      </ContainerWithTitle>
    );
  }

  return (
    <ContainerWithTitle
      manageSectionVisibility={props.manageCharacterSheetVisibility}
      title={characterData.name}
    >
      <Card>
        <CharacterSheetDetails
          openReincarnationSystem={openReincarnation}
          openClassRanksSystem={openClassRanks}
          openCharacterInventory={openInventory}
          openSkillsSystem={handleOpenSkills}
          characterData={characterData}
        />
      </Card>
    </ContainerWithTitle>
  );
};

export default CharacterSheet;
