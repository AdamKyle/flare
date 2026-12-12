import React, { ReactNode } from 'react';

import CompactWeaponMastery from './compact-weapon-mastery';
import { CLASS_RANK_INFINITE_SCROLL_BATCH_SIZE } from '../constants/class-rank-list-constants';
import { resolveClassRankProgressVariant } from '../utils/resolve-class-rank-progress-variant';
import { resolveClassRankVisualState } from '../utils/resolve-class-rank-visual-state';
import ClassRankDetailContentProps from './types/class-rank-detail-content-props';
import { surfaceVariantStyles } from '../../../../reusable-components/cards/styles/variant-card/variant-styles';
import ClassDetail from '../../../../reusable-components/class/components/class-detail';
import ClassSpecialtySummaryCard from '../../../../reusable-components/class-mastery/components/class-specialty-summary-card';
import { resolveClassRankCardVariant } from '../../../../reusable-components/class-mastery/utils/resolve-class-rank-card-variant';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import { useProgressiveList } from 'ui/infinite-scroll/hooks/use-progressive-list';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import { ProgressBarSize } from 'ui/progress/enums/progress-bar-size';
import ProgressBar from 'ui/progress/progress-bar';
import Separator from 'ui/separator/separator';

const ClassRankDetailContent = ({
  selected_rank: selectedRank,
  class_specialties: classSpecialties,
  automation_restricted: automationRestricted,
  switching_class_id: switchingClassId,
  switch_error: switchError,
  on_switch_class: onSwitchClass,
  on_open_class: onOpenClass,
  on_open_specialty: onOpenSpecialty,
  switch_class_action_in_footer: switchClassActionInFooter = false,
}: ClassRankDetailContentProps): ReactNode => {
  const visualState = resolveClassRankVisualState(selectedRank);
  const progressVariant = resolveClassRankProgressVariant(visualState);
  const surfaceStyles = surfaceVariantStyles(
    resolveClassRankCardVariant(progressVariant)
  );

  const belongingSpecialties = classSpecialties.filter(
    (specialty) => specialty.game_class_id === selectedRank.game_class_id
  );

  const isSwitching = switchingClassId === selectedRank.game_class_id;
  const hasWeaponMasteries = selectedRank.weapon_masteries.length > 0;
  const hasSpecialties = belongingSpecialties.length > 0;
  const hasSwitchClass = switchClassActionInFooter
    ? !selectedRank.is_active && Boolean(switchError)
    : !selectedRank.is_active;

  const levelProgressValue = selectedRank.is_mastered
    ? 1
    : selectedRank.current_xp;
  const levelProgressMax = selectedRank.is_mastered
    ? 1
    : selectedRank.required_xp;
  const levelProgressLabel = selectedRank.is_mastered
    ? 'Mastered'
    : `${selectedRank.current_xp} / ${selectedRank.required_xp} XP`;

  const weaponMasteries = useProgressiveList({
    total_items: selectedRank.weapon_masteries.length,
    batch_size: CLASS_RANK_INFINITE_SCROLL_BATCH_SIZE,
    reset_key: selectedRank.game_class_id,
  });

  const visibleWeaponMasteries = selectedRank.weapon_masteries.slice(
    0,
    weaponMasteries.visible_count
  );

  const specialties = useProgressiveList({
    total_items: belongingSpecialties.length,
    batch_size: CLASS_RANK_INFINITE_SCROLL_BATCH_SIZE,
    reset_key: selectedRank.game_class_id,
  });

  const visibleSpecialties = belongingSpecialties.slice(
    0,
    specialties.visible_count
  );

  const renderWeaponMasteries = (): ReactNode => {
    if (!hasWeaponMasteries) {
      return null;
    }

    return (
      <div className="flex flex-col gap-2">
        <h3 className="text-sm font-semibold tracking-wide text-gray-800 uppercase dark:text-gray-200">
          Weapon Masteries
        </h3>
        <InfiniteScroll
          height_class="max-h-80"
          additional_css="pr-1"
          handle_scroll={weaponMasteries.handle_scroll}
        >
          <div className="flex flex-col gap-2">
            {visibleWeaponMasteries.map((weaponMastery) => (
              <CompactWeaponMastery
                key={weaponMastery.id}
                weapon_mastery={weaponMastery}
                progress_variant={progressVariant}
              />
            ))}
          </div>
        </InfiniteScroll>
      </div>
    );
  };

  const renderSpecialties = (): ReactNode => {
    if (!hasSpecialties) {
      return null;
    }

    return (
      <div className="flex flex-col gap-2">
        <h3 className="text-sm font-semibold tracking-wide text-gray-800 uppercase dark:text-gray-200">
          Class Specialties
        </h3>
        <InfiniteScroll
          height_class="max-h-80"
          additional_css="pr-1"
          handle_scroll={specialties.handle_scroll}
        >
          <div className="flex flex-col gap-2">
            {visibleSpecialties.map((specialty) => (
              <ClassSpecialtySummaryCard
                key={specialty.id}
                class_mastery={specialty.class_mastery}
                progress_variant={progressVariant}
                on_click={onOpenSpecialty}
              />
            ))}
          </div>
        </InfiniteScroll>
      </div>
    );
  };

  const renderSwitchError = (): ReactNode => {
    if (!switchError) {
      return null;
    }

    return <Alert variant={AlertVariant.DANGER}>{switchError}</Alert>;
  };

  const renderSwitchClass = (): ReactNode => {
    if (selectedRank.is_active) {
      return null;
    }

    if (switchClassActionInFooter) {
      return renderSwitchError();
    }

    return (
      <div className="flex flex-col gap-2">
        {renderSwitchError()}
        <Button
          label="Switch Class"
          variant={ButtonVariant.PRIMARY}
          disabled={
            selectedRank.is_locked || automationRestricted || isSwitching
          }
          aria_busy={isSwitching}
          on_click={() => onSwitchClass(selectedRank.game_class_id)}
        />
      </div>
    );
  };

  return (
    <div className="flex flex-col">
      <h2 className="text-xl font-bold text-gray-900 dark:text-gray-100">
        {selectedRank.class_name}
      </h2>

      <ClassDetail
        game_class={selectedRank.class_detail}
        on_open_class={onOpenClass}
        single_column
      />

      <Separator additional_css="my-0" />

      <div
        className={`flex flex-col gap-2 rounded-lg border p-3 ${surfaceStyles}`}
      >
        <ProgressBar
          value={levelProgressValue}
          max={levelProgressMax}
          size={ProgressBarSize.THIN}
          label={`Level: ${selectedRank.level}`}
          value_label={levelProgressLabel}
          variant={progressVariant}
        />
      </div>

      {hasWeaponMasteries && <Separator additional_css="my-0" />}
      {renderWeaponMasteries()}

      {hasSpecialties && <Separator additional_css="my-0" />}
      {renderSpecialties()}

      {hasSwitchClass && <Separator additional_css="my-0" />}
      {renderSwitchClass()}
    </div>
  );
};

export default ClassRankDetailContent;
