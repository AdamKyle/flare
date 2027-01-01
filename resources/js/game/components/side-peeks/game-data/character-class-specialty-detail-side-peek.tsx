import React, { Fragment, ReactNode, useState } from 'react';

import CharacterClassSpecialtyDetailSidePeekProps from './types/character-class-specialty-detail-side-peek-props';
import ClassMasteryDetail from '../../../reusable-components/class-mastery/components/class-mastery-detail';
import { useClassRanksApi } from '../../character-sheet/class-ranks/api/hooks/use-class-ranks-api';
import { useClassSpecialtiesApi } from '../../character-sheet/class-ranks/api/hooks/use-class-specialties-api';
import ClassRankRestrictionNotice from '../../character-sheet/class-ranks/components/class-rank-restriction-notice';
import { buildSpecialtyManagementRows } from '../../character-sheet/class-ranks/components/specialty-management/utils/build-specialty-management-rows';
import SpecialtyReplacementPicker from '../../character-sheet/class-ranks/components/specialty-replacement-picker';
import { useClassRankRestriction } from '../../character-sheet/class-ranks/hooks/use-class-rank-restriction';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';
import { ProgressBarSize } from 'ui/progress/enums/progress-bar-size';
import { ProgressBarVariant } from 'ui/progress/enums/progress-bar-variant';
import ProgressBar from 'ui/progress/progress-bar';
import Separator from 'ui/separator/separator';
import { useSidePeekOptions } from 'ui/side-peek/options/hooks/use-side-peek-options';
import SidePeekOptionDefinition from 'ui/side-peek/options/types/side-peek-option-definition';

const CharacterClassSpecialtyDetailSidePeek = ({
  character_id: characterId,
  game_class_special_id: gameClassSpecialId,
}: CharacterClassSpecialtyDetailSidePeekProps): ReactNode => {
  const classRanksApi = useClassRanksApi({ characterId });
  const classSpecialtiesApi = useClassSpecialtiesApi({ characterId });
  const {
    is_restricted: isRestricted,
    restriction_message: restrictionMessage,
  } = useClassRankRestriction();

  const [selectedReplacementId, setSelectedReplacementId] = useState<
    number | null
  >(null);

  const rows = classSpecialtiesApi.data
    ? buildSpecialtyManagementRows(
        classSpecialtiesApi.data.class_specialties,
        classSpecialtiesApi.data.specials_equipped,
        classSpecialtiesApi.data.other_class_specials,
        classRanksApi.data
      )
    : [];

  const targetRow = rows.find(
    (row) => row.definition.id === gameClassSpecialId
  );

  const specialsEquipped = classSpecialtiesApi.data?.specials_equipped ?? [];

  const equippedRow = targetRow?.is_equipped
    ? (specialsEquipped.find(
        (specialEquipped) =>
          specialEquipped.game_class_special_id === gameClassSpecialId
      ) ?? null)
    : null;

  const isDamageSpecialty = targetRow?.is_damage ?? false;

  const equippedDamageSpecialty =
    specialsEquipped.find(
      (specialEquipped) => specialEquipped.specialty_damage > 0
    ) ?? null;

  const isBusy =
    classSpecialtiesApi.equippingSpecialtyId === gameClassSpecialId ||
    classSpecialtiesApi.swappingSpecialtyId === gameClassSpecialId ||
    (!!equippedRow &&
      classSpecialtiesApi.unequippingSpecialtyId === equippedRow.id);

  const loadErrorMessage =
    classRanksApi.error ??
    classSpecialtiesApi.error ??
    'Unable to load Class Specialty details.';

  const handleUnequip = (): void => {
    if (!equippedRow) {
      return;
    }

    void classSpecialtiesApi.unequipSpecialty(equippedRow.id);
  };

  const handleEquip = (): void => {
    void classSpecialtiesApi.equipSpecialty(gameClassSpecialId);
  };

  const handleReplaceDamageSpecialty = (): void => {
    if (!equippedDamageSpecialty) {
      return;
    }

    void classSpecialtiesApi.swapSpecialty(
      gameClassSpecialId,
      equippedDamageSpecialty.id
    );
  };

  const handleReplaceSpecialty = (): void => {
    if (selectedReplacementId === null) {
      return;
    }

    void classSpecialtiesApi.swapSpecialty(
      gameClassSpecialId,
      selectedReplacementId
    );
  };

  const resolveFooterOptions = (): SidePeekOptionDefinition[] => {
    if (!targetRow) {
      return [];
    }

    if (equippedRow) {
      return [
        {
          id: 'unequip',
          label: 'Unequip',
          loading_label: 'Unequipping...',
          variant: ButtonVariant.DANGER,
          disabled: isRestricted,
          loading: isBusy,
          on_click: handleUnequip,
        },
      ];
    }

    if (!targetRow.is_accessible) {
      return [];
    }

    if (
      specialsEquipped.length < 3 &&
      !(isDamageSpecialty && equippedDamageSpecialty)
    ) {
      return [
        {
          id: 'equip',
          label: 'Equip',
          loading_label: 'Equipping...',
          variant: ButtonVariant.PRIMARY,
          disabled: isRestricted,
          loading: isBusy,
          on_click: handleEquip,
        },
      ];
    }

    if (isDamageSpecialty && equippedDamageSpecialty) {
      return [
        {
          id: 'replace-damage',
          label: `Replace ${equippedDamageSpecialty.class_mastery.name}`,
          loading_label: 'Replacing...',
          variant: ButtonVariant.PRIMARY,
          disabled: isRestricted,
          loading: isBusy,
          on_click: handleReplaceDamageSpecialty,
        },
      ];
    }

    return [
      {
        id: 'replace-specialty',
        label: 'Replace Specialty',
        loading_label: 'Replacing...',
        variant: ButtonVariant.PRIMARY,
        disabled: selectedReplacementId === null || isRestricted,
        loading: isBusy,
        on_click: handleReplaceSpecialty,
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
        <Alert variant={AlertVariant.DANGER}>{loadErrorMessage}</Alert>
      </div>
    );
  }

  if (!targetRow) {
    return (
      <div className="p-4">
        <Alert variant={AlertVariant.DANGER}>
          That Class Specialty could not be found.
        </Alert>
      </div>
    );
  }

  const targetSpecialty = targetRow.definition;
  const ownerRank = classRanksApi.data.find(
    (classRank) => classRank.game_class_id === targetSpecialty.game_class_id
  );
  const learnedProgress = equippedRow ?? targetRow.progress ?? null;

  const renderLearnedProgress = (): ReactNode => {
    if (!learnedProgress) {
      return null;
    }

    const isMastered = learnedProgress.is_mastered;
    const progressValue = isMastered ? 1 : learnedProgress.current_xp;
    const progressMax = isMastered ? 1 : learnedProgress.required_xp;
    const progressValueLabel = isMastered
      ? 'Mastered'
      : `${learnedProgress.current_xp} / ${learnedProgress.required_xp} XP`;

    return (
      <ProgressBar
        value={progressValue}
        max={progressMax}
        size={ProgressBarSize.THIN}
        label={`Specialty Level ${learnedProgress.level}`}
        value_label={progressValueLabel}
        variant={ProgressBarVariant.ARTIC}
      />
    );
  };

  const renderOwnerClassLevel = (): ReactNode => {
    if (!ownerRank) {
      return null;
    }

    return (
      <Fragment>
        <Dt>Current Class Level</Dt>
        <Dd>{ownerRank.level}</Dd>
      </Fragment>
    );
  };

  const renderMutationError = (): ReactNode => {
    if (!classSpecialtiesApi.mutationError) {
      return null;
    }

    return (
      <Alert variant={AlertVariant.DANGER}>
        {classSpecialtiesApi.mutationError}
      </Alert>
    );
  };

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

  const currentClassLevel = ownerRank?.level ?? 0;

  const renderTopContext = (): ReactNode => {
    if (equippedRow) {
      return (
        <p className="text-glacier-800 dark:text-glacier-200 text-sm">
          This Specialty is currently equipped.
        </p>
      );
    }

    if (targetRow.is_locked_level) {
      return (
        <p className="text-glacier-800 dark:text-glacier-200 text-sm">
          Requires Class Level {targetSpecialty.requires_class_rank_level}.
          Current Class Level {currentClassLevel}.
        </p>
      );
    }

    if (!targetRow.is_accessible) {
      return null;
    }

    if (
      specialsEquipped.length < 3 &&
      !(isDamageSpecialty && equippedDamageSpecialty)
    ) {
      return (
        <p className="text-glacier-800 dark:text-glacier-200 text-sm">
          This Specialty can be equipped.
        </p>
      );
    }

    if (isDamageSpecialty && equippedDamageSpecialty) {
      return (
        <p className="text-glacier-800 dark:text-glacier-200 text-sm">
          Only one Damage Specialty may be equipped. Equipping{' '}
          {targetSpecialty.name} will replace{' '}
          {equippedDamageSpecialty.class_mastery.name}.
        </p>
      );
    }

    return (
      <div className="flex flex-col gap-3">
        <p className="text-glacier-800 dark:text-glacier-200 text-sm">
          All 3 Specialty slots are full. Choose a Specialty to replace.
        </p>
        <SpecialtyReplacementPicker
          equipped_specialties={specialsEquipped}
          selected_id={selectedReplacementId}
          on_select={setSelectedReplacementId}
        />
      </div>
    );
  };

  const topContext = renderTopContext();

  const statusParts: string[] = [
    targetSpecialty.class_mastery.type === 'attack' ? 'Attack' : 'Passive',
  ];

  if (isDamageSpecialty) {
    statusParts.push('Damage');
  }

  if (equippedRow) {
    statusParts.push('Equipped');
  } else if (targetRow.is_locked_level) {
    statusParts.push('Locked');
  } else if (targetRow.is_available) {
    statusParts.push('Available');
  }

  return (
    <div className="flex h-full min-h-0 flex-col overflow-y-auto px-4 py-4 sm:px-5">
      {renderRestrictionNotice()}
      <h2 className="text-lg font-semibold text-gray-900 dark:text-gray-100">
        {targetSpecialty.name}
      </h2>
      <p className="text-sm text-gray-700 dark:text-gray-300">
        {statusParts.join(' · ')}
      </p>
      <Dl>
        <Dt>Class</Dt>
        <Dd>{targetSpecialty.class_name}</Dd>
        <Dt>Requires Class Level</Dt>
        <Dd>{targetSpecialty.requires_class_rank_level}</Dd>
        {renderOwnerClassLevel()}
      </Dl>
      {renderLearnedProgress()}
      {topContext}
      <Separator additional_css="my-3" />
      <ClassMasteryDetail class_mastery={targetSpecialty.class_mastery} />
      {renderMutationError()}
    </div>
  );
};

export default CharacterClassSpecialtyDetailSidePeek;
