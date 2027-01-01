import React, { ReactNode, useState } from 'react';

import CharacterClassRankDetailSidePeekProps from './types/character-class-rank-detail-side-peek-props';
import { useClassRanksApi } from '../../character-sheet/class-ranks/api/hooks/use-class-ranks-api';
import { useClassSpecialtiesApi } from '../../character-sheet/class-ranks/api/hooks/use-class-specialties-api';
import ClassRankDetailContent from '../../character-sheet/class-ranks/components/class-rank-detail-content';
import ClassRankDetailStack from '../../character-sheet/class-ranks/components/class-rank-detail-stack';
import ClassRankRestrictionNotice from '../../character-sheet/class-ranks/components/class-rank-restriction-notice';
import { useClassRankRestriction } from '../../character-sheet/class-ranks/hooks/use-class-rank-restriction';
import { useOpenCharacterClassSpecialtyDetail } from '../../character-sheet/class-ranks/hooks/use-open-character-class-specialty-detail';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import { useSidePeekOptions } from 'ui/side-peek/options/hooks/use-side-peek-options';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const CharacterClassRankDetailSidePeek = ({
  character_id: characterId,
  game_class_id: gameClassId,
}: CharacterClassRankDetailSidePeekProps): ReactNode => {
  const {
    is_restricted: automationRestricted,
    restriction_message: restrictionMessage,
  } = useClassRankRestriction();

  const classRanksApi = useClassRanksApi({ characterId });
  const classSpecialtiesApi = useClassSpecialtiesApi({ characterId });
  const { openCharacterClassSpecialtyDetail } =
    useOpenCharacterClassSpecialtyDetail();

  const [nestedGameClassId, setNestedGameClassId] = useState<number | null>(
    null
  );

  const selectedRank = classRanksApi.data.find(
    (classRank) => classRank.game_class_id === gameClassId
  );

  const isSwitching = classRanksApi.switchingClassId === gameClassId;

  const handleSwitchClass = (switchGameClassId: number): void => {
    void classRanksApi.switchClass(switchGameClassId);
  };

  const handleCloseNestedClass = (): void => {
    setNestedGameClassId(null);
  };

  const handleSwitchSelectedClass = (): void => {
    if (!selectedRank) {
      return;
    }

    handleSwitchClass(selectedRank.game_class_id);
  };

  const resolveFooterOptions = (): SidePeekOptionDefinition[] => {
    if (!selectedRank || selectedRank.is_active || nestedGameClassId !== null) {
      return [];
    }

    return [
      {
        id: 'switch-class',
        label: 'Switch Class',
        loading_label: 'Switching...',
        variant: ButtonVariant.PRIMARY,
        disabled: selectedRank.is_locked || automationRestricted,
        loading: isSwitching,
        on_click: handleSwitchSelectedClass,
      },
    ];
  };

  useSidePeekOptions(resolveFooterOptions());

  if (classRanksApi.loading || classSpecialtiesApi.loading) {
    return (
      <div className="p-4">
        <InfiniteLoader />
      </div>
    );
  }

  if (classRanksApi.error || !classSpecialtiesApi.data) {
    return (
      <div className="p-4">
        <Alert variant={AlertVariant.DANGER}>
          {classRanksApi.error ??
            classSpecialtiesApi.error ??
            'Unable to load Class Rank details.'}
        </Alert>
      </div>
    );
  }

  if (!selectedRank) {
    return (
      <div className="p-4">
        <Alert variant={AlertVariant.DANGER}>
          That Class could not be found.
        </Alert>
      </div>
    );
  }

  const handleOpenSpecialty = (gameClassSpecialId: number): void => {
    const specialty = classSpecialtiesApi.data?.class_specialties.find(
      (candidate) => candidate.id === gameClassSpecialId
    );

    if (!specialty) {
      return;
    }

    openCharacterClassSpecialtyDetail(
      characterId,
      gameClassSpecialId,
      specialty.name
    );
  };

  const classSpecialties = classSpecialtiesApi.data.class_specialties;

  const renderRestrictionNotice = (): ReactNode => {
    if (restrictionMessage === null) {
      return null;
    }

    return (
      <div className="mb-4">
        <ClassRankRestrictionNotice restriction_message={restrictionMessage} />
      </div>
    );
  };

  const renderNestedClass = (): ReactNode => {
    if (nestedGameClassId === null) {
      return null;
    }

    return (
      <ClassRankDetailStack
        character_id={characterId}
        game_class_id={nestedGameClassId}
        rank_catalog={classRanksApi.data}
        class_specialties={classSpecialties}
        automation_restricted={automationRestricted}
        switching_class_id={classRanksApi.switchingClassId}
        switch_error={classRanksApi.mutationError}
        on_close={handleCloseNestedClass}
        on_switch_class={handleSwitchClass}
      />
    );
  };

  return (
    <div className="relative flex h-full min-h-0 flex-col overflow-hidden">
      <div className="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-5">
        {renderRestrictionNotice()}
        <ClassRankDetailContent
          selected_rank={selectedRank}
          rank_catalog={classRanksApi.data}
          class_specialties={classSpecialties}
          automation_restricted={automationRestricted}
          switching_class_id={classRanksApi.switchingClassId}
          switch_error={classRanksApi.mutationError}
          on_switch_class={handleSwitchClass}
          on_open_class={setNestedGameClassId}
          on_open_specialty={handleOpenSpecialty}
          switch_class_action_in_footer
        />
      </div>

      {renderNestedClass()}
    </div>
  );
};

export default CharacterClassRankDetailSidePeek;
