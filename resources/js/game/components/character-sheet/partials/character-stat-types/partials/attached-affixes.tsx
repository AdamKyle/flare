import React, { ReactNode } from 'react';

import AttachedAffixesProps from './types/attached-affixes-props';
import ItemAffixDefinition from '../../../../../api-definitions/items/equippable-item-definitions/item-affix-definition';
import { getStatAbbreviation, getStatName } from '../../../enums/stat-types';

const isAffixField = (
  affix: ItemAffixDefinition,
  key: string
): key is keyof ItemAffixDefinition => key in affix;

const AttachedAffixes = ({
  attached_affixes,
  stat_type,
}: AttachedAffixesProps): ReactNode => {
  return attached_affixes.map((attachedAffix: ItemAffixDefinition) => {
    const abbreviatedStat = getStatAbbreviation(stat_type);
    const modifierKey = `${abbreviatedStat}_mod`;

    const modifierValue = isAffixField(attachedAffix, modifierKey)
      ? Number(attachedAffix[modifierKey] ?? 0)
      : 0;
    return (
      <li key={attachedAffix.id}>
        <span className="text-gray-700 dark:text-gray-300">
          {attachedAffix.name}
        </span>{' '}
        <span className="text-emerald-700 dark:text-emerald-500">
          (+
          {(modifierValue * 100).toFixed(2)}
          %) towards {getStatName(stat_type)}
        </span>
      </li>
    );
  });
};

export default AttachedAffixes;
