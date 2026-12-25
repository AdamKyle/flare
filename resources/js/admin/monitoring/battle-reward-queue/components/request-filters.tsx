import React, { ChangeEvent } from 'react';

import { RequestFiltersProps } from '../types/component-props';
import { rewardQueueFilterOptions } from '../values/reward-queue-filter-options';

const isFilterOptionName = (
  name: string
): name is keyof typeof rewardQueueFilterOptions =>
  name in rewardQueueFilterOptions;

export default function RequestFilters({
  filters,
  onChange,
}: RequestFiltersProps) {
  const handleFilterChange =
    (name: string) =>
    (event: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
      onChange({
        ...filters,
        [name]: event.target.value,
      });
    };

  return (
    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
      {Object.entries(filters).map(([name, value]) => {
        const options = isFilterOptionName(name)
          ? rewardQueueFilterOptions[name]
          : undefined;
        const label = name.replaceAll('_', ' ');
        const inputType = name.startsWith('date_') ? 'date' : 'text';

        return (
          <label className="text-sm font-medium capitalize" key={name}>
            {label}
            {options ? (
              <select
                className="mt-1 w-full rounded border border-gray-300 bg-white p-2 dark:border-gray-600 dark:bg-gray-800"
                value={value}
                onChange={handleFilterChange(name)}
              >
                <option value="">All</option>
                {options.map((option) => (
                  <option value={option.value} key={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
            ) : (
              <input
                className="mt-1 w-full rounded border border-gray-300 bg-white p-2 dark:border-gray-600 dark:bg-gray-800"
                type={inputType}
                value={value}
                onChange={handleFilterChange(name)}
              />
            )}
          </label>
        );
      })}
    </div>
  );
}
