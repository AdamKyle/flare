import React from 'react';

import DefinitionRow from '../../../../../../reusable-components/viewable-sections/definition-row';
import InfoLabel from '../../../../../../reusable-components/viewable-sections/info-label';
import Section from '../../../../../../reusable-components/viewable-sections/section';
import StatRowInteger from '../../../../../../reusable-components/viewable-sections/stat-row-integer';
import { formatSignedPercent } from '../../../../../../util/format-number';
import HealingSectionProps from '../../types/partials/item-view/healing-section-props';
import {
  baseHealingModifierToolTipDescription,
  baseHealingToolTipDescription,
} from '../../utils/tool-tip-description-builder';

const HealingSection = ({ healing, baseHealingMod }: HealingSectionProps) => {
  const baseMod = Number(baseHealingMod ?? 0);
  const hasChild = baseMod > 0;

  if (healing === 0 && !hasChild) {
    return null;
  }

  const renderUpIcon = (value: number) => {
    if (value <= 0) {
      return null;
    }

    return (
      <i
        className="fas fa-chevron-up text-emerald-600 dark:text-emerald-400"
        aria-hidden="true"
      />
    );
  };

  const renderBaseModRow = () => {
    if (baseMod <= 0) {
      return null;
    }

    return (
      <DefinitionRow
        left={
          <div className="ml-4 inline-flex items-center gap-2">
            <InfoLabel
              label="Base Healing Mod"
              tooltip={baseHealingModifierToolTipDescription(baseMod)}
              tooltipAlign="right"
              tooltipRenderAsPercent
              tooltipSize="sm"
            />
          </div>
        }
        right={
          <span className="ml-4 inline-flex items-center gap-2 whitespace-nowrap">
            {renderUpIcon(baseMod)}
            <span className="font-semibold text-emerald-700 tabular-nums dark:text-emerald-400">
              {formatSignedPercent(baseMod)}
            </span>
          </span>
        }
      />
    );
  };

  return (
    <Section title="Healing">
      <StatRowInteger
        label="Healing"
        value={healing}
        tooltip={baseHealingToolTipDescription(healing)}
        tooltipAlign="right"
      />

      {renderBaseModRow()}
    </Section>
  );
};

export default HealingSection;
