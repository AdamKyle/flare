import React, { ChangeEvent } from 'react';

import MonitorCard from './monitor-card';
import MonitoringStatusChart from '../../components/monitoring-status-chart';
import useScrollToElement from '../../hooks/use-scroll-to-element';
import useBatchCraftingDashboard from '../hooks/use-batch-crafting-dashboard';
import BatchCraftingSummaryCard from '../types/batch-crafting-summary-card';
import humanizeBatchCraftingStatus from '../utils/humanize-batch-crafting-status';
import { DAY_OPTIONS } from '../values/day-options';

export default function BatchCraftingDashboard() {
  const {
    loading,
    error,
    days,
    set_days: setDays,
    summary,
    chart_points: chartPoints,
    chart_series: chartSeries,
    active,
    runs,
    filters,
    update_filters: updateFilters,
    apply_table_filter: applyTableFilter,
    set_page: setPage,
    logs,
    set_log_page: setLogPage,
    log_severity: logSeverity,
    update_log_severity: updateLogSeverity,
  } = useBatchCraftingDashboard();

  const { scroll_to_element: scrollToElement } = useScrollToElement();
  const runsTableElementId = 'batch-crafting-runs-table';

  const handleSummaryFilter = (
    filter: Partial<typeof filters> | null
  ): void => {
    if (filter === null) {
      return;
    }

    applyTableFilter(filter);
    scrollToElement(runsTableElementId);
  };

  const handleDaysChange = (event: ChangeEvent<HTMLSelectElement>) => {
    setDays(event.target.value);
  };

  const handleCharacterNameChange = (event: ChangeEvent<HTMLInputElement>) => {
    updateFilters({ ...filters, character_name: event.target.value });
  };

  const handleDateFromChange = (event: ChangeEvent<HTMLInputElement>) => {
    updateFilters({ ...filters, date_from: event.target.value });
  };

  const handleDateToChange = (event: ChangeEvent<HTMLInputElement>) => {
    updateFilters({ ...filters, date_to: event.target.value });
  };

  const handleBatchTypeChange = (event: ChangeEvent<HTMLInputElement>) => {
    updateFilters({ ...filters, batch_type: event.target.value });
  };

  const handlePreviousRunsPage = () => {
    setPage(runs.current_page - 1);
  };

  const handleNextRunsPage = () => {
    setPage(runs.current_page + 1);
  };

  const handleLogSeverityChange = (event: ChangeEvent<HTMLSelectElement>) => {
    updateLogSeverity(event.target.value);
  };

  const handlePreviousLogsPage = () => {
    setLogPage(logs.current_page - 1);
  };

  const handleNextLogsPage = () => {
    setLogPage(logs.current_page + 1);
  };

  const levelColor = (level: string): string => {
    const normalizedLevel = level.toUpperCase();

    if (['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'].includes(normalizedLevel)) {
      return 'text-red-700 dark:text-red-300';
    }

    if (normalizedLevel === 'WARNING') {
      return 'text-amber-700 dark:text-amber-300';
    }

    return 'text-gray-700 dark:text-gray-200';
  };

  const renderActiveBatches = () => {
    if (active.length === 0) {
      return null;
    }

    return (
      <MonitorCard>
        <h2 className="mb-3 text-lg font-semibold text-gray-900 dark:text-white">
          Active Batches
        </h2>
        <div className="grid gap-3 md:hidden">
          {active.map((row) => (
            <div
              key={row.character_id}
              className="rounded border border-gray-200 p-3 text-sm dark:border-gray-700"
            >
              <div className="font-semibold">{row.character_name ?? '—'}</div>
              <dl className="mt-2 grid grid-cols-2 gap-2 text-xs">
                <div>
                  <dt className="text-gray-500 dark:text-gray-400">Type</dt>
                  <dd>{row.batch_type}</dd>
                </div>
                <div>
                  <dt className="text-gray-500 dark:text-gray-400">
                    Disposition
                  </dt>
                  <dd>{row.disposition}</dd>
                </div>
                <div>
                  <dt className="text-gray-500 dark:text-gray-400">Crafted</dt>
                  <dd>{row.crafted_count}</dd>
                </div>
                <div>
                  <dt className="text-gray-500 dark:text-gray-400">Failed</dt>
                  <dd>{row.failed_count}</dd>
                </div>
              </dl>
            </div>
          ))}
        </div>
        <div className="hidden overflow-x-auto md:block">
          <table className="w-full text-left text-sm">
            <thead>
              <tr className="border-b border-gray-200 dark:border-gray-700">
                <th scope="col" className="py-2 pr-4 font-semibold">
                  Character
                </th>
                <th scope="col" className="py-2 pr-4 font-semibold">
                  Type
                </th>
                <th scope="col" className="py-2 pr-4 font-semibold">
                  Disposition
                </th>
                <th scope="col" className="py-2 pr-4 font-semibold">
                  Started
                </th>
                <th scope="col" className="py-2 pr-4 font-semibold">
                  Crafted
                </th>
                <th scope="col" className="py-2 font-semibold">
                  Failed
                </th>
              </tr>
            </thead>
            <tbody>
              {active.map((row) => (
                <tr
                  key={row.character_id}
                  className="border-b border-gray-100 dark:border-gray-800"
                >
                  <td className="py-2 pr-4">{row.character_name ?? '—'}</td>
                  <td className="py-2 pr-4">{row.batch_type}</td>
                  <td className="py-2 pr-4">{row.disposition}</td>
                  <td className="py-2 pr-4">{row.started_at ?? '—'}</td>
                  <td className="py-2 pr-4">{row.crafted_count}</td>
                  <td className="py-2">{row.failed_count}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </MonitorCard>
    );
  };

  const renderRecentRunsMobile = () => {
    if (runs.data.length === 0) {
      return (
        <p className="py-4 text-center text-gray-500 dark:text-gray-400">
          No runs found.
        </p>
      );
    }

    return runs.data.map((row) => (
      <div
        key={row.id}
        className="rounded border border-gray-200 p-3 text-sm dark:border-gray-700"
      >
        <div className="font-semibold">{row.character?.name ?? '—'}</div>
        <dl className="mt-2 grid grid-cols-2 gap-2 text-xs">
          <div>
            <dt className="text-gray-500 dark:text-gray-400">Type</dt>
            <dd>{row.batch_type}</dd>
          </div>
          <div>
            <dt className="text-gray-500 dark:text-gray-400">Status</dt>
            <dd>{humanizeBatchCraftingStatus(row)}</dd>
          </div>
          <div>
            <dt className="text-gray-500 dark:text-gray-400">Crafted</dt>
            <dd>{row.crafted_count}</dd>
          </div>
          <div>
            <dt className="text-gray-500 dark:text-gray-400">Failed</dt>
            <dd>{row.failed_count}</dd>
          </div>
        </dl>
      </div>
    ));
  };

  const renderRecentRunsDesktop = () => {
    if (runs.data.length === 0) {
      return (
        <tr>
          <td
            colSpan={7}
            className="py-4 text-center text-gray-500 dark:text-gray-400"
          >
            No runs found.
          </td>
        </tr>
      );
    }

    return runs.data.map((row) => (
      <tr
        key={row.id}
        className="border-b border-gray-100 dark:border-gray-800"
      >
        <td className="py-2 pr-4">{row.character?.name ?? '—'}</td>
        <td className="py-2 pr-4">{row.batch_type}</td>
        <td className="py-2 pr-4">{row.disposition}</td>
        <td className="py-2 pr-4 capitalize">
          {humanizeBatchCraftingStatus(row)}
        </td>
        <td className="py-2 pr-4">{row.started_at ?? '—'}</td>
        <td className="py-2 pr-4">{row.crafted_count}</td>
        <td className="py-2">{row.failed_count}</td>
      </tr>
    ));
  };

  const renderLogs = () => {
    if (logs.data.length === 0) {
      return (
        <p className="text-sm text-gray-500 dark:text-gray-400">
          No log entries found.
        </p>
      );
    }

    return (
      <ul className="grid gap-3">
        {logs.data.map((entry, index) => (
          <li
            key={`${entry.detail_id}-${index}`}
            className="border-b border-gray-100 pb-2 text-xs dark:border-gray-800"
          >
            <div className="flex flex-wrap items-baseline gap-x-2">
              <span className="text-gray-400 dark:text-gray-500">
                {entry.timestamp ?? 'Unknown time'}
              </span>
              <span
                className={`font-semibold uppercase ${levelColor(entry.severity)}`}
              >
                {entry.severity}
              </span>
            </div>
            <p className="mt-1 text-gray-700 dark:text-gray-200">
              {entry.message}
            </p>
          </li>
        ))}
      </ul>
    );
  };

  return (
    <div className="space-y-5 pb-16 text-gray-900 dark:text-gray-100">
      {loading && (
        <p role="status" aria-live="polite">
          Loading batch crafting monitoring data…
        </p>
      )}
      {error !== null && (
        <p
          className="rounded border border-rose-400 bg-rose-100 p-3 text-rose-800 dark:border-rose-700 dark:bg-rose-950 dark:text-rose-100"
          role="alert"
        >
          {error}
        </p>
      )}

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        {(
          [
            {
              label: 'Total Runs',
              value: summary.total_runs,
              filter: null,
            },
            {
              label: 'Active',
              value: summary.active,
              filter: { status: 'active' },
            },
            {
              label: 'Completed',
              value: summary.completed,
              filter: { status: 'completed' },
            },
            {
              label: 'Cancelled',
              value: summary.cancelled,
              filter: { status: 'cancelled' },
            },
            {
              label: 'Total Crafted',
              value: summary.total_crafted,
              filter: null,
            },
            {
              label: 'Total Failed',
              value: summary.total_failed,
              filter: null,
            },
          ] as BatchCraftingSummaryCard[]
        ).map(({ label, value, filter }) => {
          return (
            <MonitorCard
              key={label}
              onClick={
                filter !== null ? () => handleSummaryFilter(filter) : undefined
              }
              ariaLabel={
                filter !== null ? `Filter recent runs by ${label}` : undefined
              }
            >
              <div className="text-sm text-gray-600 dark:text-gray-300">
                {label}
              </div>
              <div className="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                {value}
              </div>
            </MonitorCard>
          );
        })}
      </div>

      <div>
        <label className="mb-3 block text-sm font-medium">
          Period
          <select
            className="ml-2 rounded border border-gray-300 bg-white p-2 text-base dark:border-gray-600 dark:bg-gray-800"
            value={days}
            onChange={handleDaysChange}
          >
            {DAY_OPTIONS.map((opt) => (
              <option key={opt.value} value={opt.value}>
                {opt.label}
              </option>
            ))}
          </select>
        </label>
        <MonitoringStatusChart
          title="Batch Crafting Over Time"
          description="Runs, items crafted, and failures per day."
          points={chartPoints}
          series={chartSeries}
        />
      </div>

      {renderActiveBatches()}

      <div id={runsTableElementId}>
        <MonitorCard>
          <h2 className="mb-3 text-lg font-semibold text-gray-900 dark:text-white">
            Recent Runs
          </h2>
          <div className="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <label className="text-sm font-medium">
              Character name
              <input
                className="mt-1 w-full rounded border border-gray-300 bg-white p-2 text-base dark:border-gray-600 dark:bg-gray-800"
                type="text"
                value={filters.character_name}
                onChange={handleCharacterNameChange}
              />
            </label>
            <label className="text-sm font-medium">
              Date from
              <input
                className="mt-1 w-full rounded border border-gray-300 bg-white p-2 text-base dark:border-gray-600 dark:bg-gray-800"
                type="date"
                value={filters.date_from}
                onChange={handleDateFromChange}
              />
            </label>
            <label className="text-sm font-medium">
              Date to
              <input
                className="mt-1 w-full rounded border border-gray-300 bg-white p-2 text-base dark:border-gray-600 dark:bg-gray-800"
                type="date"
                value={filters.date_to}
                onChange={handleDateToChange}
              />
            </label>
            <label className="text-sm font-medium">
              Batch type
              <input
                className="mt-1 w-full rounded border border-gray-300 bg-white p-2 text-base dark:border-gray-600 dark:bg-gray-800"
                type="text"
                value={filters.batch_type}
                onChange={handleBatchTypeChange}
              />
            </label>
          </div>
          <div className="grid gap-3 md:hidden">{renderRecentRunsMobile()}</div>
          <div className="hidden overflow-x-auto md:block">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b border-gray-200 dark:border-gray-700">
                  <th scope="col" className="py-2 pr-4 font-semibold">
                    Character
                  </th>
                  <th scope="col" className="py-2 pr-4 font-semibold">
                    Type
                  </th>
                  <th scope="col" className="py-2 pr-4 font-semibold">
                    Disposition
                  </th>
                  <th scope="col" className="py-2 pr-4 font-semibold">
                    Status
                  </th>
                  <th scope="col" className="py-2 pr-4 font-semibold">
                    Started
                  </th>
                  <th scope="col" className="py-2 pr-4 font-semibold">
                    Crafted
                  </th>
                  <th scope="col" className="py-2 font-semibold">
                    Failed
                  </th>
                </tr>
              </thead>
              <tbody>{renderRecentRunsDesktop()}</tbody>
            </table>
          </div>
          <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
            <span className="text-sm text-gray-600 dark:text-gray-300">
              Page {runs.current_page} of {runs.last_page}
            </span>
            <div className="flex gap-2">
              <button
                type="button"
                className="rounded border border-gray-300 px-3 py-2 text-sm disabled:opacity-50 dark:border-gray-600"
                disabled={runs.current_page <= 1}
                onClick={handlePreviousRunsPage}
              >
                Previous
              </button>
              <button
                type="button"
                className="rounded border border-gray-300 px-3 py-2 text-sm disabled:opacity-50 dark:border-gray-600"
                disabled={runs.current_page >= runs.last_page}
                onClick={handleNextRunsPage}
              >
                Next
              </button>
            </div>
          </div>
        </MonitorCard>
      </div>
      <MonitorCard>
        <h2 className="mb-3 text-lg font-semibold text-gray-900 dark:text-white">
          Batch Crafting Logs
        </h2>
        <div className="mb-3">
          <label className="text-sm font-medium">
            Severity
            <select
              className="ml-2 rounded border border-gray-300 bg-white p-2 text-base dark:border-gray-600 dark:bg-gray-800"
              value={logSeverity}
              onChange={handleLogSeverityChange}
            >
              <option value="">All</option>
              <option value="error">Error</option>
              <option value="warning">Warning</option>
              <option value="info">Info</option>
              <option value="debug">Debug</option>
            </select>
          </label>
        </div>
        {renderLogs()}
        <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
          <span className="text-sm text-gray-600 dark:text-gray-300">
            Page {logs.current_page} of {logs.last_page}
          </span>
          <div className="flex gap-2">
            <button
              type="button"
              className="rounded border border-gray-300 px-3 py-2 text-sm disabled:opacity-50 dark:border-gray-600"
              disabled={logs.current_page <= 1}
              onClick={handlePreviousLogsPage}
            >
              Previous
            </button>
            <button
              type="button"
              className="rounded border border-gray-300 px-3 py-2 text-sm disabled:opacity-50 dark:border-gray-600"
              disabled={logs.current_page >= logs.last_page}
              onClick={handleNextLogsPage}
            >
              Next
            </button>
          </div>
        </div>
      </MonitorCard>
    </div>
  );
}
