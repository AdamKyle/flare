import React, { ReactNode } from 'react';

import ExplorationCombatSummarySection from './exploration-combat-summary-section';
import ExplorationCurrenciesSection from './exploration-currencies-section';
import ExplorationProgressSection from './exploration-progress-section';
import ExplorationResultsCardProps from '../types/exploration-results-card-props';

import { PillTabsOverflow } from 'ui/tabs/enums/pill-tabs-overflow';
import PillTabs from 'ui/tabs/pill-tabs';

const ExplorationResultsCard = ({
  output,
  active_index: activeIndex,
  on_active_index_change: onActiveIndexChange,
}: ExplorationResultsCardProps): ReactNode => {
  const tabs = [
    {
      label: 'Exploration Progress',
      component: ExplorationProgressSection,
      props: {
        chart_points: output.chart_points,
        totals: output.totals,
      },
    },
    {
      label: 'Currencies Gained',
      component: ExplorationCurrenciesSection,
      props: {
        chart_points: output.chart_points,
        currencies: output.currencies,
      },
    },
    {
      label: 'Combat Summary',
      component: ExplorationCombatSummarySection,
      props: {
        chart_points: output.chart_points,
        damage: output.damage,
        healing: output.healing,
        blocked: output.blocked,
      },
    },
  ] as const;

  return (
    <section
      aria-label="Exploration results"
      className="min-w-0 rounded-md border border-gray-300 p-3 dark:border-gray-700"
    >
      <PillTabs
        tabs={tabs}
        ariaLabel="Exploration results"
        additional_tab_css="w-full"
        activeIndex={activeIndex}
        onActiveIndexChange={onActiveIndexChange}
        overflow={PillTabsOverflow.ROWS}
      />
    </section>
  );
};

export default ExplorationResultsCard;
