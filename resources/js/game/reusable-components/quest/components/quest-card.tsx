import React, { ReactNode } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import VariantCard from '../../cards/variant-card';
import {
  QUEST_TREE_STATE_ICON,
  QUEST_TREE_STATE_LABELS,
  QUEST_TREE_STATE_SHORT_LABELS,
} from '../enums/quest-tree-state';
import { QUEST_TREE_STATE_CARD_VARIANT } from '../styles/quest-tree-state-styles';
import QuestCardProps from '../types/quest-card-props';

const QuestCard = ({
  quest_id: questId,
  name,
  kind_label: kindLabel,
  state,
  npc_name: npcName,
  child_count: childCount,
  context_label: contextLabel,
  on_open_quest: onOpenQuest,
}: QuestCardProps): ReactNode => {
  const variant = state
    ? QUEST_TREE_STATE_CARD_VARIANT[state]
    : CardVariant.QUEST;
  const secondaryTextStyles = secondaryTextVariantStyles(variant);

  const hasChildQuests = typeof childCount === 'number' && childCount > 0;

  const canOpenQuest = Boolean(onOpenQuest);
  const ariaLabel = canOpenQuest ? `Open Quest details for ${name}` : name;

  const handleOpenQuest = onOpenQuest ? () => onOpenQuest(questId) : undefined;

  const renderState = (): ReactNode => {
    if (!state) {
      return null;
    }

    return (
      <span
        className={`flex items-center gap-1 text-xs font-medium ${secondaryTextStyles}`}
      >
        <span aria-hidden="true">{QUEST_TREE_STATE_ICON[state]}</span>
        <span>{QUEST_TREE_STATE_SHORT_LABELS[state]}</span>
        <span className="sr-only">{QUEST_TREE_STATE_LABELS[state]}</span>
      </span>
    );
  };

  const renderMeta = (): ReactNode => {
    const hasMeta = Boolean(contextLabel) || Boolean(npcName) || hasChildQuests;

    if (!hasMeta) {
      return null;
    }

    return (
      <div className={`flex flex-col gap-0.5 text-xs ${secondaryTextStyles}`}>
        {contextLabel && <span>{contextLabel}</span>}
        {npcName && <span>Quest Giver: {npcName}</span>}
        {hasChildQuests && (
          <span>
            {childCount} {childCount === 1 ? 'child Quest' : 'child Quests'}
          </span>
        )}
      </div>
    );
  };

  return (
    <VariantCard
      variant={variant}
      aria_label={ariaLabel}
      on_click={handleOpenQuest}
    >
      <i
        className={`ra ra-scroll-unfurled text-2xl ${secondaryTextStyles}`}
        aria-hidden="true"
      />
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        <span className="text-sm font-semibold break-words">{name}</span>
        {kindLabel && (
          <span className={`text-xs ${secondaryTextStyles}`}>{kindLabel}</span>
        )}
        {renderState()}
        {renderMeta()}
      </div>
    </VariantCard>
  );
};

export default QuestCard;
