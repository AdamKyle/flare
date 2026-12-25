import React from 'react';

import RewardQueueCard from './reward-queue-card';
import { StaleQueueAlertProps } from '../types/component-props';

export default function StaleQueueAlert({
  count,
  repairing,
  onView,
  onRepair,
}: StaleQueueAlertProps) {
  return (
    <RewardQueueCard className="border-mango-tango-400 bg-mango-tango-100 dark:border-mango-tango-600 dark:bg-mango-tango-950">
      <div role="alert">
        <h2 className="text-mango-tango-900 dark:text-mango-tango-100 text-lg font-semibold">
          {count} stale reward queue {count === 1 ? 'entry' : 'entries'}{' '}
          detected
        </h2>
        <p className="text-mango-tango-900 dark:text-mango-tango-100 mt-2 text-sm">
          Processing appears to have paused before completion. Ledger-backed
          rows can be resumed from their durable step; only legacy pre-ledger
          rows are failed.
        </p>
        <div className="mt-4 flex flex-wrap gap-2">
          <button
            type="button"
            className="border-mango-tango-800 text-mango-tango-900 dark:border-mango-tango-400 dark:text-mango-tango-100 rounded border px-4 py-2"
            onClick={onView}
          >
            View stale queues
          </button>
          <button
            type="button"
            className="bg-mango-tango-800 dark:bg-mango-tango-800 rounded px-4 py-2 text-white disabled:opacity-50"
            disabled={repairing}
            onClick={onRepair}
          >
            {repairing ? 'Recovering…' : 'Recover stale queues'}
          </button>
        </div>
      </div>
    </RewardQueueCard>
  );
}
