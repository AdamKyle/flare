import clsx from 'clsx';
import React, { ReactNode, useRef } from 'react';

import { PillTabsOverflow } from 'ui/tabs/enums/pill-tabs-overflow';
import { TabItemPresentation } from 'ui/tabs/types/tab-item';
import TabsListProps from 'ui/tabs/types/tabs-list-props';

const TabsList = ({
  tabs,
  ariaLabel,
  activeIndex,
  onSelect,
  tabIds,
  panelIds,
  additional_tab_css,
  overflow,
  compact_icon_spacers,
}: TabsListProps) => {
  const tabButtonRefs = useRef<Array<HTMLButtonElement | null>>([]);

  const isScrollable = overflow === PillTabsOverflow.SCROLL;
  const wrapsOntoRows = overflow === PillTabsOverflow.ROWS;

  const tabListOverflowClassName = clsx(
    isScrollable && [
      'w-full overflow-x-auto',
      'scrollbar-thin scrollbar-thumb-gray-400 scrollbar-track-gray-100',
      'dark:scrollbar-thumb-gray-500 dark:scrollbar-track-gray-700',
      'scrollbar-thumb-rounded-md',
    ],
    wrapsOntoRows && 'w-full flex-wrap gap-1 @lg:flex-nowrap @lg:gap-0'
  );
  const tabFlexClassName = clsx({
    'flex-auto shrink-0 whitespace-nowrap': isScrollable,
    'flex-auto @lg:flex-1': wrapsOntoRows,
    'flex-1': !isScrollable && !wrapsOntoRows,
  });
  const labelWhitespaceClassName = isScrollable
    ? 'whitespace-nowrap'
    : 'whitespace-normal';

  const selectAndFocusTab = (index: number): void => {
    onSelect(index);
    tabButtonRefs.current[index]?.focus();
  };

  const resolveKeyboardTargetIndex = (key: string): number | null => {
    if (key === 'ArrowRight') {
      return (activeIndex + 1) % tabs.length;
    }

    if (key === 'ArrowLeft') {
      return (activeIndex - 1 + tabs.length) % tabs.length;
    }

    if (key === 'Home') {
      return 0;
    }

    if (key === 'End') {
      return tabs.length - 1;
    }

    return null;
  };

  const handleTabListKeyDown = (
    event: React.KeyboardEvent<HTMLDivElement>
  ): void => {
    const targetIndex = resolveKeyboardTargetIndex(event.key);

    if (targetIndex === null) {
      return;
    }

    event.preventDefault();
    selectAndFocusTab(targetIndex);
  };

  const iconSpacerClassName = clsx(
    'w-4 shrink-0 sm:w-5',
    compact_icon_spacers ? 'hidden sm:block' : 'block'
  );

  const renderIconSpacer = (): ReactNode => (
    <span className={iconSpacerClassName} aria-hidden="true" />
  );

  const renderActivityIcon = (tabItem: TabItemPresentation): ReactNode => {
    if (!tabItem.activity_icon) {
      return renderIconSpacer();
    }

    return (
      <i
        className={clsx(
          'w-4 shrink-0 text-center leading-none sm:w-5',
          tabItem.icon_styles,
          tabItem.activity_icon
        )}
        aria-hidden="true"
      />
    );
  };

  const renderActivityScreenReaderText = (
    tabItem: TabItemPresentation
  ): ReactNode => {
    if (!tabItem.activity_icon) {
      return null;
    }

    return <span className="sr-only">(new)</span>;
  };

  const renderLabel = (tabItem: TabItemPresentation): ReactNode => (
    <span className="flex min-w-0 items-center justify-center gap-1 sm:gap-1.5">
      {renderActivityIcon(tabItem)}
      <span
        className={clsx(
          'min-w-0 flex-1 text-center leading-tight',
          labelWhitespaceClassName
        )}
      >
        {tabItem.label}
      </span>
      {renderIconSpacer()}
      {renderActivityScreenReaderText(tabItem)}
    </span>
  );

  const handleTabClick = (tabIndex: number) => () => {
    onSelect(tabIndex);
  };

  const renderTab = (
    tabItem: TabItemPresentation,
    tabIndex: number
  ): ReactNode => {
    const isSelected = tabIndex === activeIndex;
    const rovingTabIndex = isSelected ? 0 : -1;
    const tabStateClassName = isSelected
      ? 'border-danube-500 text-danube-700 dark:border-danube-300 dark:text-danube-200 bg-gray-300 shadow-sm dark:bg-gray-500'
      : 'text-gray-800 dark:text-gray-200';

    return (
      <button
        key={tabIds[tabIndex]}
        id={tabIds[tabIndex]}
        ref={(tabButton) => {
          tabButtonRefs.current[tabIndex] = tabButton;
        }}
        role="tab"
        aria-selected={isSelected}
        aria-controls={panelIds[tabIndex]}
        tabIndex={rovingTabIndex}
        className={clsx(
          'focus-visible:ring-brand-600 dark:focus-visible:ring-brand-400',
          tabFlexClassName,
          'rounded-md border border-transparent px-2 py-1 text-center text-xs font-medium transition-colors focus:outline-none focus-visible:ring-2 sm:px-3 sm:py-1.5 sm:text-sm',
          tabStateClassName
        )}
        onClick={handleTabClick(tabIndex)}
        type="button"
        data-guide-target={tabItem.data_guide_target}
      >
        {renderLabel(tabItem)}
      </button>
    );
  };

  if (tabs.length === 0) {
    return null;
  }

  return (
    <div
      role="tablist"
      aria-label={ariaLabel}
      aria-orientation="horizontal"
      onKeyDown={handleTabListKeyDown}
      className={clsx(
        'flex rounded-md border border-gray-300 bg-gray-100 p-1 dark:border-gray-600 dark:bg-gray-700',
        tabListOverflowClassName,
        additional_tab_css
      )}
    >
      {tabs.map(renderTab)}
    </div>
  );
};

export default TabsList;
