import React, { ReactNode } from 'react';

import MonsterFightResultActionsProps from './types/monster-fight-result-actions-props';

import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

const MonsterFightResultActions = ({
  has_won_fight: hasWonFight,
  is_disabled: isDisabled,
  on_attack_again: onAttackAgain,
  on_clear: onClear,
}: MonsterFightResultActionsProps): ReactNode => {
  if (!hasWonFight) {
    return (
      <div className="w-full text-center">
        <Button
          label="Reset fight"
          variant={ButtonVariant.DANGER}
          additional_css="w-full lg:w-1/3 mt-2"
          on_click={onClear}
          disabled={isDisabled}
        />
      </div>
    );
  }

  return (
    <div className="flex w-full flex-col items-center gap-2 text-center lg:flex-row lg:justify-center">
      <Button
        label="Attack Again!"
        variant={ButtonVariant.PRIMARY}
        additional_css="w-full lg:w-1/3"
        on_click={onAttackAgain}
        disabled={isDisabled}
      />
      <Button
        label="Clear"
        variant={ButtonVariant.DANGER}
        additional_css="w-full lg:w-1/3"
        on_click={onClear}
        disabled={isDisabled}
      />
    </div>
  );
};

export default MonsterFightResultActions;
