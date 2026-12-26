import React, { ChangeEvent } from 'react';

import MonitoringCard from './monitoring-card';
import AdminPaginationControls from '../../../shared/components/admin-pagination-controls';
import { ExplorationLogsTableProps } from '../types/component-props';

export default function ExplorationLogsTable({
  logs,
  filters,
  onFiltersChange,
  onPageChange,
}: ExplorationLogsTableProps) {
  const handleCharacterNameChange = (event: ChangeEvent<HTMLInputElement>) => {
    onFiltersChange({ ...filters, character_name: event.target.value });
  };

  const handleStoppedReasonChange = (event: ChangeEvent<HTMLInputElement>) => {
    onFiltersChange({
      ...filters,
      stopped_reason: event.target.value,
      stopped_by_player: false,
    });
  };

  const handleDateFromChange = (event: ChangeEvent<HTMLInputElement>) => {
    onFiltersChange({ ...filters, date_from: event.target.value });
  };

  const handleDateToChange = (event: ChangeEvent<HTMLInputElement>) => {
    onFiltersChange({ ...filters, date_to: event.target.value });
  };

  const renderEmptyLogs = () => {
    if (logs.data.length > 0) {
      return null;
    }

    return (
      <p className="p-4 text-center text-gray-700 dark:text-gray-300">
        No exploration logs found.
      </p>
    );
  };

  return (
    <MonitoringCard
      title="Recent Exploration Runs"
      description="Completed and active exploration logs."
    >
      <div id="exploration-logs-table" />
      <div className="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <label className="text-sm font-medium">
          Character name
          <input
            className="mt-1 w-full rounded border border-gray-300 bg-white p-2 dark:border-gray-600 dark:bg-gray-800"
            type="text"
            value={filters.character_name}
            onChange={handleCharacterNameChange}
          />
        </label>
        <label className="text-sm font-medium">
          Stopped reason
          <input
            className="mt-1 w-full rounded border border-gray-300 bg-white p-2 dark:border-gray-600 dark:bg-gray-800"
            type="text"
            value={filters.stopped_reason}
            onChange={handleStoppedReasonChange}
          />
        </label>
        <label className="text-sm font-medium">
          Date from
          <input
            className="mt-1 w-full rounded border border-gray-300 bg-white p-2 dark:border-gray-600 dark:bg-gray-800"
            type="date"
            value={filters.date_from}
            onChange={handleDateFromChange}
          />
        </label>
        <label className="text-sm font-medium">
          Date to
          <input
            className="mt-1 w-full rounded border border-gray-300 bg-white p-2 dark:border-gray-600 dark:bg-gray-800"
            type="date"
            value={filters.date_to}
            onChange={handleDateToChange}
          />
        </label>
      </div>
      <div className="overflow-x-auto">
        <table className="w-full min-w-[800px] text-left text-sm">
          <thead>
            <tr className="border-b dark:border-gray-700">
              <th scope="col" className="p-2">
                Character
              </th>
              <th scope="col" className="p-2">
                Started
              </th>
              <th scope="col" className="p-2">
                Ended
              </th>
              <th scope="col" className="p-2">
                Fights
              </th>
              <th scope="col" className="p-2">
                Kills
              </th>
              <th scope="col" className="p-2">
                XP
              </th>
              <th scope="col" className="p-2">
                Skill XP
              </th>
              <th scope="col" className="p-2">
                Stopped reason
              </th>
            </tr>
          </thead>
          <tbody>
            {logs.data.map((log) => (
              <tr className="border-t dark:border-gray-700" key={log.id}>
                <td className="p-2">{log.character?.name ?? '—'}</td>
                <td className="p-2">{log.started_at ?? '—'}</td>
                <td className="p-2">{log.ended_at ?? '—'}</td>
                <td className="p-2">{log.fights}</td>
                <td className="p-2">{log.kills}</td>
                <td className="p-2">{log.xp_gained.toLocaleString()}</td>
                <td className="p-2">{log.skill_xp_gained.toLocaleString()}</td>
                <td className="p-2">{log.stopped_reason ?? '—'}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {renderEmptyLogs()}
      </div>
      <AdminPaginationControls
        response={logs}
        label="exploration logs"
        on_page_change={onPageChange}
      />
    </MonitoringCard>
  );
}
