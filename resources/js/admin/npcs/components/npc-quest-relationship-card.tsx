import React, { ReactNode } from 'react';

import NpcQuestRelationshipCardProps from './types/npc-quest-relationship-card-props';
import { CardVariant } from '../../../game/reusable-components/cards/enums/variant-card-variant';
import { secondaryTextVariantStyles } from '../../../game/reusable-components/cards/styles/variant-card/variant-styles';
import VariantCard from '../../../game/reusable-components/cards/variant-card';
import { questCardFocusRingStyles } from '../../../game/reusable-components/quest/styles/quest-card-styles';
import { NpcQuestRelatedItemDefinition } from '../api/definitions/npc-quest-definition';

const NpcQuestRelationshipCard = ({
  quest,
  on_open_quest: onOpenQuest,
  on_open_item: onOpenItem,
}: NpcQuestRelationshipCardProps): ReactNode => {
  const secondaryTextStyles = secondaryTextVariantStyles(CardVariant.QUEST);

  const handleOpenItem = (item: NpcQuestRelatedItemDefinition) => () => {
    onOpenItem(item.id, item.name);
  };

  const handleOpenQuest = () => {
    onOpenQuest?.(quest.id);
  };

  const renderItemLink = (
    label: string,
    item: NpcQuestRelatedItemDefinition | null
  ): ReactNode => {
    if (!item) {
      return null;
    }

    return (
      <span className="flex items-center gap-1">
        <span>{label}:</span>
        <button
          type="button"
          onClick={handleOpenItem(item)}
          className={`text-danube-700 hover:text-danube-600 decoration-danube-400 dark:text-danube-700 dark:hover:text-danube-600 dark:decoration-danube-400 font-medium underline underline-offset-2 ${questCardFocusRingStyles()}`}
        >
          {item.name}
        </button>
      </span>
    );
  };

  const renderQuestAction = (): ReactNode => {
    const content = (
      <>
        <i
          className={`ra ra-scroll-unfurled text-2xl ${secondaryTextStyles}`}
          aria-hidden="true"
        />
        <span className="text-sm font-semibold break-words">{quest.name}</span>
      </>
    );

    if (!onOpenQuest) {
      return <div className="flex w-full items-center gap-2">{content}</div>;
    }

    return (
      <button
        type="button"
        onClick={handleOpenQuest}
        aria-label={`Open Quest details for ${quest.name}`}
        className={`flex w-full items-center gap-2 text-left ${questCardFocusRingStyles()}`}
      >
        {content}
      </button>
    );
  };

  return (
    <VariantCard variant={CardVariant.QUEST} aria_label={quest.name}>
      <div className="flex min-w-0 flex-1 flex-col gap-1">
        {renderQuestAction()}

        <div
          className={`flex flex-wrap gap-x-4 gap-y-1 text-xs ${secondaryTextStyles}`}
        >
          {renderItemLink('Required', quest.required_item)}
          {renderItemLink('Secondary', quest.secondary_required_item)}
          {renderItemLink('Reward', quest.reward_item)}
        </div>
      </div>
    </VariantCard>
  );
};

export default NpcQuestRelationshipCard;
