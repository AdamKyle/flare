import clsx from 'clsx';
import React, { Fragment, ReactNode } from 'react';

import AdminRolledGemCardProps from './types/admin-rolled-gem-card-props';
import { CardVariant } from '../../../../game/reusable-components/cards/enums/variant-card-variant';
import { surfaceVariantStyles } from '../../../../game/reusable-components/cards/styles/variant-card/variant-styles';
import { gemTypeLabel } from '../../../../game/reusable-components/gems/enums/gem-type';
import VisibleRolledGemGroup from '../types/visible-rolled-gem-group';
import buildVisibleRolledGemGroups from '../utils/build-visible-rolled-gem-groups';

import { formatPercent } from 'game-utils/format-number';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';

const AdminRolledGemCard = ({
  roll,
  source_label: sourceLabel,
  source_name: sourceName,
  display_groups: displayGroups,
  profile_name: profileName,
  on_activate: onActivate,
  activating,
}: AdminRolledGemCardProps): ReactNode => {
  const hasIdentityDetails =
    roll.crafting_skills.length > 0 || roll.monster_atonement !== null;
  const monsterAtonementAmount = roll.monster_atonement_amount;
  const hasMonsterAtonementAmount =
    monsterAtonementAmount !== null && monsterAtonementAmount > 0;

  const activateButtonLabel = activating ? 'Activating…' : 'Make Active';

  const visibleGroups = buildVisibleRolledGemGroups(roll, displayGroups);

  const renderProfileName = (): ReactNode => {
    if (!profileName) {
      return null;
    }

    return (
      <p className="text-mulled-wine-700 dark:text-mulled-wine-300 text-sm font-medium">
        {profileName}
      </p>
    );
  };

  const renderHeader = (): ReactNode => (
    <div className="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
      <div>
        {renderProfileName()}
        <h3 className="text-mulled-wine-900 dark:text-mulled-wine-100 text-lg font-semibold">
          Roll #{roll.roll_number}
        </h3>
        <p className="text-mulled-wine-700 dark:text-mulled-wine-300 text-sm">
          {sourceLabel}: {sourceName}
        </p>
      </div>
      {renderActionOrBadge()}
    </div>
  );

  const renderActionOrBadge = (): ReactNode => {
    if (roll.is_active) {
      return (
        <span className="w-fit rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200">
          Active
        </span>
      );
    }

    if (!onActivate) {
      return null;
    }

    return (
      <Button
        label={activateButtonLabel}
        variant={ButtonVariant.PRIMARY}
        additional_css="text-sm px-3 py-1.5 w-fit"
        on_click={onActivate}
        disabled={activating}
      />
    );
  };

  const renderCraftingSkills = (): ReactNode => {
    if (roll.crafting_skills.length === 0) {
      return null;
    }

    return (
      <Fragment>
        <Dt>Crafting Skills</Dt>
        <Dd>{roll.crafting_skills.map((skill) => skill.name).join(', ')}</Dd>
      </Fragment>
    );
  };

  const renderMonsterAtonementAmount = (): ReactNode => {
    if (!hasMonsterAtonementAmount) {
      return null;
    }

    return (
      <Fragment>
        <Dt>Monster Atonement Amount</Dt>
        <Dd>{formatPercent(monsterAtonementAmount)}</Dd>
      </Fragment>
    );
  };

  const renderMonsterAtonement = (): ReactNode => {
    if (roll.monster_atonement === null) {
      return null;
    }

    return (
      <Fragment>
        <Dt>Monster Atonement</Dt>
        <Dd>{gemTypeLabel(roll.monster_atonement)}</Dd>
        {renderMonsterAtonementAmount()}
      </Fragment>
    );
  };

  const renderIdentityDetails = (): ReactNode => {
    if (!hasIdentityDetails) {
      return null;
    }

    return (
      <Dl>
        {renderCraftingSkills()}
        {renderMonsterAtonement()}
      </Dl>
    );
  };

  const renderGroup = (group: VisibleRolledGemGroup): ReactNode => (
    <div key={group.title} className="mt-4">
      <h4 className="text-mulled-wine-800 dark:text-mulled-wine-200 mb-2 text-sm font-semibold">
        {group.title}
      </h4>
      <Dl>
        {group.fields.map(({ field, value }) => (
          <Fragment key={field.rolled_field}>
            <Dt>{field.label}</Dt>
            <Dd>{formatPercent(value)}</Dd>
          </Fragment>
        ))}
      </Dl>
    </div>
  );

  return (
    <div
      className={clsx(
        'rounded-sm border p-3 md:p-4',
        surfaceVariantStyles(CardVariant.ADMIN_ROLLED_GEM)
      )}
    >
      {renderHeader()}
      {renderIdentityDetails()}
      {visibleGroups.map(renderGroup)}
    </div>
  );
};

export default AdminRolledGemCard;
