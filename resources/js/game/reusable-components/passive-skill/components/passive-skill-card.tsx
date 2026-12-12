import React, { ReactNode } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import PassiveSkillCardProps from '../types/passive-skill-card-props';

const PassiveSkillCard = ({
  passive_skill_id: passiveSkillId,
  name,
  effect_label: effectLabel,
  unlocks_at_level: unlocksAtLevel,
  max_level: maxLevel,
  on_open_passive_skill: onOpenPassiveSkill,
}: PassiveSkillCardProps): ReactNode => {
  const handleOpenPassiveSkill = onOpenPassiveSkill
    ? () => onOpenPassiveSkill(passiveSkillId)
    : undefined;
  const ariaLabel = onOpenPassiveSkill
    ? `Open Passive Skill details for ${name}`
    : name;
  const secondaryTextStyles = secondaryTextVariantStyles(
    CardVariant.PASSIVE_SKILL
  );

  const hasUnlocksAtLevel =
    typeof unlocksAtLevel === 'number' && unlocksAtLevel > 0;
  const hasMaxLevel = typeof maxLevel === 'number' && maxLevel > 0;

  return (
    <VariantCard
      variant={CardVariant.PASSIVE_SKILL}
      aria_label={ariaLabel}
      on_click={handleOpenPassiveSkill}
    >
      <i className="ra ra-book text-2xl" aria-hidden="true" />
      <span className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        <span
          className={`flex flex-col gap-0.5 text-xs ${secondaryTextStyles}`}
        >
          <span>{effectLabel}</span>
          {hasUnlocksAtLevel && <span>Unlocks At Level: {unlocksAtLevel}</span>}
          {hasMaxLevel && <span>Max Level: {maxLevel}</span>}
        </span>
      </span>
    </VariantCard>
  );
};

export default PassiveSkillCard;
