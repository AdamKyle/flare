import React, { ReactNode, useId } from 'react';

import SkillContributingItemCardProps from './types/skill-contributing-item-card-props';
import VariantCard from '../../../../reusable-components/cards/variant-card';
import { resolveItemCardVariant } from '../../../../reusable-components/item/utils/resolve-item-card-variant';
import {
  resolveItemPositionLabel,
  resolveItemTypeLabel,
} from '../../../../reusable-components/item/utils/resolve-item-labels';
import { GuideTargets } from '../../../guide-quests/walkthrough/registry/guide-targets';
import { SkillBonusItemSource } from '../enums/skill-bonus-item-source';
import { buildSkillItemStyleShape } from '../utils/build-skill-item-style-shape';
import { formatSkillPercentage } from '../utils/format-skill-percentage';

const SkillContributingItemCard = ({
  item,
  on_open: onOpen,
}: SkillContributingItemCardProps): ReactNode => {
  const detailsId = useId();

  const styleShape = buildSkillItemStyleShape(item);
  const isQuestItem = item.source === SkillBonusItemSource.QUEST;
  const dataGuideTarget = isQuestItem
    ? GuideTargets.SKILL_QUEST_ITEM
    : undefined;

  const handleOpenItem = (): void => onOpen(item);

  const renderSource = (): ReactNode => {
    if (isQuestItem) {
      return (
        <span>
          <strong>Source</strong>: Quest Item
        </span>
      );
    }

    return (
      <span>
        <strong>Source</strong>: Equipped
        {item.position ? ` (${resolveItemPositionLabel(item.position)})` : ''}
      </span>
    );
  };

  const renderSkillBonus = (): ReactNode => {
    if (item.skill_bonus <= 0) {
      return null;
    }

    return (
      <span>
        <strong>Skill Bonus</strong>: {formatSkillPercentage(item.skill_bonus)}
      </span>
    );
  };

  const renderSkillXpBonus = (): ReactNode => {
    if (item.skill_training_bonus <= 0) {
      return null;
    }

    return (
      <span>
        <strong>Skill XP Bonus</strong>:{' '}
        {formatSkillPercentage(item.skill_training_bonus)}
      </span>
    );
  };

  return (
    <VariantCard
      variant={resolveItemCardVariant(styleShape)}
      aria_label={item.name}
      aria_describedby={detailsId}
      data_guide_target={dataGuideTarget}
      on_click={handleOpenItem}
    >
      <i
        className="ra ra-bone-knife text-2xl text-gray-800 dark:text-gray-400"
        aria-hidden="true"
      />
      <span className="flex flex-col">
        <span className="text-lg font-semibold">{item.name}</span>
        <span id={detailsId} className="flex flex-col gap-1 text-sm">
          <span>
            <strong>Type</strong>: {resolveItemTypeLabel(item.type)}
          </span>
          {renderSource()}
          {renderSkillBonus()}
          {renderSkillXpBonus()}
        </span>
      </span>
    </VariantCard>
  );
};

export default SkillContributingItemCard;
