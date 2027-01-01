import React, { ReactNode } from 'react';

import MonsterAttackButtonsProps from './types/monster-attack-buttons-props';
import { useGuideTarget } from '../../../../guide-quests/walkthrough/hooks/use-guide-target';
import { GuideTargets } from '../../../../guide-quests/walkthrough/registry/guide-targets';
import AttackButtonsContainer from '../../../components/fight-section/attack-buttons-container';
import { AttackType } from '../enums/attack-type';

import Button from 'ui/buttons/button';
import { ButtonGradientVarient } from 'ui/buttons/enums/button-gradient-variant';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import GradientButton from 'ui/buttons/gradient-button';

const MonsterAttackButtons = ({
  is_disabled: isDisabled,
  on_attack: onAttack,
}: MonsterAttackButtonsProps): ReactNode => {
  const manualFightActionsGuideTarget = useGuideTarget(
    GuideTargets.MANUAL_FIGHT_ACTIONS
  );

  const handleAttack = () => {
    onAttack(AttackType.ATTACK);
  };

  const handleCast = () => {
    onAttack(AttackType.CAST);
  };

  const handleAttackAndCast = () => {
    onAttack(AttackType.ATTACK_AND_CAST);
  };

  const handleCastAndAttack = () => {
    onAttack(AttackType.CAST_AND_ATTACK);
  };

  const handleDefend = () => {
    onAttack(AttackType.DEFEND);
  };

  return (
    <div {...manualFightActionsGuideTarget}>
      <AttackButtonsContainer>
        <Button
          label="Attack"
          variant={ButtonVariant.PRIMARY}
          additional_css="w-full lg:w-1/3"
          on_click={handleAttack}
          disabled={isDisabled}
        />
        <Button
          label="Cast"
          variant={ButtonVariant.PRIMARY}
          additional_css="w-full lg:w-1/3"
          on_click={handleCast}
          disabled={isDisabled}
        />
      </AttackButtonsContainer>
      <AttackButtonsContainer>
        <GradientButton
          label="Atk & Cast"
          gradient={ButtonGradientVarient.DANGER_TO_PRIMARY}
          additional_css="w-full lg:w-1/3"
          on_click={handleAttackAndCast}
          disabled={isDisabled}
        />
        <GradientButton
          label="Cast & Atk"
          gradient={ButtonGradientVarient.PRIMARY_TO_DANGER}
          additional_css="w-full lg:w-1/3"
          on_click={handleCastAndAttack}
          disabled={isDisabled}
        />
      </AttackButtonsContainer>
      <AttackButtonsContainer>
        <Button
          label="Defend"
          variant={ButtonVariant.PRIMARY}
          additional_css="w-full lg:w-1/3"
          on_click={handleDefend}
          disabled={isDisabled}
        />
      </AttackButtonsContainer>
    </div>
  );
};

export default MonsterAttackButtons;
