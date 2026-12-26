import React from 'react';

import RewardQueueCard from './reward-queue-card';
import SummaryCardsProps from '../types/summary-cards-props';

const FILTERABLE_STATUSES = new Set([
  'pending',
  'processing',
  'resumable',
  'completed',
  'failed',
]);

export default function SummaryCards({ summary, onFilter }: SummaryCardsProps) {
  const handleFilter = (label: string) => () => {
    onFilter?.(label);
  };

  return (
    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
      {Object.entries(summary).map(([label, value]) => {
        const filterable = FILTERABLE_STATUSES.has(label) && onFilter != null;
        if (filterable) {
          return (
            <button
              key={label}
              type="button"
              className="hover:border-danube-400 focus:ring-danube-400 dark:hover:border-danube-500 dark:focus:ring-danube-300 cursor-pointer rounded-lg border border-gray-200 bg-white p-4 text-left shadow-sm transition-colors focus:ring-2 focus:outline-none sm:p-5 dark:border-gray-700 dark:bg-gray-900"
              onClick={handleFilter(label)}
              aria-label={`Filter by ${label}`}
            >
              <div className="text-sm text-gray-700 capitalize dark:text-gray-300">
                {label}
              </div>
              <div className="mt-1 text-3xl font-bold text-gray-900 dark:text-white">
                {value}
              </div>
            </button>
          );
        }

        return (
          <RewardQueueCard key={label}>
            <div className="text-sm text-gray-700 capitalize dark:text-gray-300">
              {label}
            </div>
            <div className="mt-1 text-3xl font-bold text-gray-900 dark:text-white">
              {value}
            </div>
          </RewardQueueCard>
        );
      })}
    </div>
  );
}
