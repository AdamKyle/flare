import clsx from 'clsx';
import React, { ReactNode } from 'react';

import CraftItemListProps from './types/craft-item-list-props';
import CurrencyDisplay from '../../../../../../../../reusable-components/currency/currency-display';
import { CurrencyDisplayMode } from '../../../../../../../../reusable-components/currency/enums/currency-display-mode';
import { CurrencyType } from '../../../../../../../../reusable-components/currency/enums/currency-type';

import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const CraftItemList = ({
  items,
  selectedItem,
  loadingMore,
  handle_scroll,
  onSelect,
}: CraftItemListProps): ReactNode => {
  const handleSelectItem = (item: Parameters<typeof onSelect>[0]) => () => {
    onSelect(item);
  };

  if (items.length === 0) {
    return (
      <p className="py-6 text-center text-sm text-gray-600 dark:text-gray-300">
        No craftable items were found.
      </p>
    );
  }

  return (
    <InfiniteScroll handle_scroll={handle_scroll} additional_css="max-h-64">
      <div className="space-y-2 pr-1">
        {items.map((item) => (
          <button
            key={item.id}
            type="button"
            onClick={handleSelectItem(item)}
            aria-pressed={selectedItem?.id === item.id}
            className={clsx(
              'w-full rounded-md border p-3 text-left transition-colors',
              selectedItem?.id === item.id
                ? 'border-danube-500 bg-danube-100 dark:bg-danube-700'
                : 'border-gray-400 bg-white hover:bg-gray-100 dark:border-gray-600 dark:bg-gray-800 dark:hover:bg-gray-900'
            )}
          >
            <span className="block font-semibold">{item.preview.name}</span>
            <span className="mt-1 flex items-center gap-1 text-sm">
              <span>Cost:</span>
              <CurrencyDisplay
                currency={CurrencyType.GOLD}
                amount={item.cost}
                display_mode={CurrencyDisplayMode.EXACT}
              />
            </span>
            <span className="block text-xs text-gray-600 dark:text-gray-400">
              Type: {item.preview.type}
            </span>
          </button>
        ))}
        {loadingMore && <InfiniteLoader />}
      </div>
    </InfiniteScroll>
  );
};

export default CraftItemList;
