import React from 'react';

import RewardQueueCard from './reward-queue-card';
import AdminPaginationControls from '../../../shared/components/admin-pagination-controls';
import { CharacterQueueTableProps } from '../types/component-props';

export default function CharacterQueueTable({
  characters,
  onSelect,
  onPageChange,
}: CharacterQueueTableProps) {
  const handleSelectRow = (row: Parameters<typeof onSelect>[0]) => () => {
    onSelect(row);
  };

  const renderEmptyCharacters = () => {
    if (characters.data.length > 0) {
      return null;
    }

    return (
      <p className="p-4 text-center text-gray-700 dark:text-gray-300">
        No character reward requests found.
      </p>
    );
  };

  return (
    <RewardQueueCard
      title="Character queues"
      description="Aggregated reward request history and current state by character."
    >
      <div className="overflow-x-auto">
        <table className="w-full min-w-[900px] text-left text-sm">
          <thead>
            <tr>
              <th className="p-2">Character</th>
              <th>Battle</th>
              <th>Quest</th>
              <th>Pending</th>
              <th>Processing</th>
              <th>Resumable</th>
              <th>Failed</th>
              <th>Completed</th>
              <th>Last request</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            {characters.data.map((row) => (
              <tr
                className="border-t dark:border-gray-700"
                key={row.character_id}
              >
                <td className="p-2 font-medium">{row.character_name}</td>
                <td>{row.battle_requests}</td>
                <td>{row.quest_requests}</td>
                <td>{row.pending_count}</td>
                <td>{row.processing_count}</td>
                <td>{row.resumable_count}</td>
                <td>{row.failed_count}</td>
                <td>{row.completed_count}</td>
                <td>{row.last_request_at}</td>
                <td>
                  <button
                    type="button"
                    className="bg-danube-700 hover:bg-danube-800 dark:bg-danube-700 dark:hover:bg-danube-800 rounded px-3 py-2 text-white"
                    onClick={handleSelectRow(row)}
                  >
                    View requests
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {renderEmptyCharacters()}
      </div>
      <AdminPaginationControls
        response={characters}
        label="characters"
        on_page_change={onPageChange}
      />
    </RewardQueueCard>
  );
}
