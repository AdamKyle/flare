import { isEmpty } from 'lodash';
import React, { ReactNode } from 'react';

import UsableItemCardContentProps from './types/usable-item-card-content-props';

const miscSkillModifierLabels = {
  increase_skill_bonus_by: 'Skill Bonus Increase',
  increase_skill_training_bonus_by: 'Skill Training Bonus Increase',
  fight_time_out_mod_bonus: 'Fight Timeout Modifier',
  move_time_out_mod_bonus: 'Move Timeout Modifier',
} as const;

const baseModifiersLabels = {
  base_ac_mod: 'Base AC Mod',
  base_damage_mod: 'Base Damage Mod',
  base_healing_mod: 'Base Healing Mod',
} as const;

type MiscSkillModKey = keyof typeof miscSkillModifierLabels;
type BaseModKey = keyof typeof baseModifiersLabels;

const miscSkillModifierKeys: MiscSkillModKey[] = [
  'increase_skill_bonus_by',
  'increase_skill_training_bonus_by',
  'fight_time_out_mod_bonus',
  'move_time_out_mod_bonus',
];

const baseModifierKeys: BaseModKey[] = [
  'base_ac_mod',
  'base_damage_mod',
  'base_healing_mod',
];

const UsableItemCardContent = ({
  item,
  details_id,
}: UsableItemCardContentProps): ReactNode => {
  const joinWithPipes = (parts: ReactNode[]): ReactNode[] =>
    parts
      .filter(Boolean)
      .flatMap((part, index) => (index > 0 ? [' | ', part] : [part]));

  const renderModifierGroup = <Key extends MiscSkillModKey | BaseModKey>(
    effectLabel: string,
    modifierKeys: Key[],
    labels: Record<Key, string>
  ): ReactNode => {
    const visibleKeys = modifierKeys.filter((mod) => (item[mod] ?? 0) > 0);
    if (isEmpty(visibleKeys)) return null;

    const parts: ReactNode[] = [
      <span key={'label-effects-' + effectLabel}>
        <strong>Effects</strong>: {effectLabel}
      </span>,
      ...visibleKeys.map((mod) => (
        <span key={mod}>
          <strong>{labels[mod]}</strong>: {((item[mod] ?? 0) * 100).toFixed(2)}%
        </span>
      )),
    ];

    return <>{joinWithPipes(parts)}</>;
  };

  const renderStatModifierDetails = (): ReactNode => {
    if (!item.stat_increase || item.stat_increase <= 0) return null;

    const parts: ReactNode[] = [
      <span key="label-effects-stats">
        <strong>Effects</strong>: All Stats Modifier
      </span>,
      <span key="inc-by">
        <strong>Increase by</strong>: {(item.stat_increase * 100).toFixed(2)}%
      </span>,
    ];

    return <>{joinWithPipes(parts)}</>;
  };

  const renderLastsFor = (): ReactNode => {
    if (!item.lasts_for) return null;

    const parts: ReactNode[] = [
      <span key="lasts-for">
        <strong>Lasts For</strong>: {item.lasts_for} Minutes
      </span>,
      <span key="can-stack">
        <strong>Can Stack?</strong>: {item.can_stack ? 'Yes' : 'No'}
      </span>,
    ];

    return <>{joinWithPipes(parts)}</>;
  };

  const renderHolyLevel = (): ReactNode => {
    if (item.holy_level == null || item.holy_level <= 0) return null;

    const parts: ReactNode[] = [
      <span key="apply-to-items">
        <strong>Apply To Items?</strong>: Yes
      </span>,
      <span key="holy-level">
        <strong>Holy Level</strong>: {item.holy_level}
      </span>,
    ];

    return <>{joinWithPipes(parts)}</>;
  };

  const renderDamagesKingdoms = (): ReactNode => {
    if (!item.damages_kingdoms || !item.kingdom_damage) return null;

    return (
      <span>
        <strong>Kingdom Damage</strong>:{' '}
        {(item.kingdom_damage * 100).toFixed(2)}%
      </span>
    );
  };

  const renderUsableDetails = (): ReactNode => {
    if (!item.lasts_for) return null;

    const parts: ReactNode[] = [
      renderModifierGroup(
        'Training Skills',
        miscSkillModifierKeys,
        miscSkillModifierLabels
      ),
      renderModifierGroup(
        'Base Modifiers',
        baseModifierKeys,
        baseModifiersLabels
      ),
      renderStatModifierDetails(),
    ];

    const hasUsableDetails = parts.some(Boolean);
    if (!hasUsableDetails) return null;

    return <>{joinWithPipes(parts)}</>;
  };

  const renderItemDetails = (): ReactNode => {
    const parts: ReactNode[] = [
      <span key="type">
        <strong>Type</strong>: {item.type}
      </span>,
      renderLastsFor(),
      renderUsableDetails(),
      renderHolyLevel(),
      renderDamagesKingdoms(),
    ];

    return <>{joinWithPipes(parts)}</>;
  };

  return (
    <>
      <i
        className="ra ra-bone-knife text-2xl text-gray-800 dark:text-gray-400"
        aria-hidden="true"
      />
      <div>
        <div className="text-lg font-semibold">{item.name}</div>
        <p className="my-2 whitespace-pre-line">{item.description}</p>
        <div id={details_id} className="text-sm">
          {renderItemDetails()}
        </div>
      </div>
    </>
  );
};

export default UsableItemCardContent;
