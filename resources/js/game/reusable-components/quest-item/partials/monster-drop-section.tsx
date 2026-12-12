import clsx from 'clsx';
import React from 'react';

import FactualLink from './factual-link';
import RelationshipGroup from './relationship-group';
import { CardVariant } from '../../cards/enums/variant-card-variant';
import { surfaceVariantStyles } from '../../cards/styles/variant-card/variant-styles';
import MonsterDropsSectionProps from '../types/partials/monster-drop-section-props';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';

const MonsterDropsSection = ({
  item,
  showSeparator,
  navigation,
}: MonsterDropsSectionProps) => {
  const monsters = item.required_monsters || [];

  if (monsters.length === 0) {
    return null;
  }

  const isPlural = monsters.length !== 1;
  const relationshipGroupTitle = isPlural
    ? 'Monsters That Drop It'
    : 'Monster That Drops It';
  const leadText = isPlural
    ? 'The following monsters have a chance to drop this quest item when defeated in manual fights or during automated exploration.'
    : `The monster ${monsters[0].name} has a chance to drop this quest item when defeated in manual fights or during automated exploration.`;

  const relationshipRowStyles = clsx(
    'rounded-md border px-3 py-2',
    surfaceVariantStyles(CardVariant.QUEST_ITEM_RELATIONSHIP)
  );

  const lead = <Alert variant={AlertVariant.INFO}>{leadText}</Alert>;

  return (
    <RelationshipGroup
      title={relationshipGroupTitle}
      show_separator={showSeparator}
      lead={lead}
    >
      {monsters.map((monster) => (
        <div
          key={`required-monster-${monster.id}`}
          className={relationshipRowStyles}
        >
          <p className="text-glacier-900 dark:text-glacier-100 font-medium">
            <FactualLink
              id={monster.id}
              label={monster.name}
              on_click={navigation.on_open_monster}
            />
          </p>
          <p className="text-glacier-700 dark:text-glacier-300 text-xs">
            While on map
            {' · '}
            <FactualLink
              id={monster.game_map.id}
              label={monster.game_map.name}
              on_click={navigation.on_open_map}
            />
          </p>
        </div>
      ))}
    </RelationshipGroup>
  );
};

export default MonsterDropsSection;
