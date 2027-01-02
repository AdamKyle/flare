import clsx from 'clsx';
import React, { useId, useMemo, useState } from 'react';

import { PillTabsAlignment } from 'ui/tabs/enums/pill-tabs-alignment';
import { PillTabsOverflow } from 'ui/tabs/enums/pill-tabs-overflow';
import TabsList from 'ui/tabs/tabs-list';
import TabsPanels from 'ui/tabs/tabs-panels';
import PillTabsProps from 'ui/tabs/types/pill-tabs-props';

const PillTabs = <PTuple extends readonly object[]>({
  tabs,
  ariaLabel = 'Tabs',
  initialIndex = 0,
  activeIndex,
  additional_css,
  additional_tab_css,
  additional_panels_css,
  additional_panel_css,
  onActiveIndexChange,
  alignment = PillTabsAlignment.CENTER,
  overflow = PillTabsOverflow.WRAP,
  keep_panels_mounted = false,
  compact_icon_spacers = false,
}: PillTabsProps<PTuple>) => {
  const [internalActiveIndex, setInternalActiveIndex] =
    useState<number>(initialIndex);

  const groupId = useId();

  const tabIds = useMemo(() => {
    return Array.from(tabs.keys()).map(
      (tabIndex: number): string => `${groupId}-tab-${tabIndex}`
    );
  }, [groupId, tabs]);

  const panelIds = useMemo(() => {
    return Array.from(tabs.keys()).map(
      (tabIndex: number): string => `${groupId}-panel-${tabIndex}`
    );
  }, [groupId, tabs]);

  const isControlled = activeIndex !== undefined;
  const resolvedActiveIndex = isControlled ? activeIndex : internalActiveIndex;

  const alignmentClassName =
    alignment === PillTabsAlignment.START ? 'items-start' : 'items-center';
  const overflowContainerClassName = clsx(
    overflow === PillTabsOverflow.ROWS && '@container'
  );

  const handleSelectTab = (index: number): void => {
    const isOutOfRange = index < 0 || index >= tabs.length;

    if (isOutOfRange) {
      return;
    }

    if (!isControlled) {
      setInternalActiveIndex(index);
    }

    if (onActiveIndexChange) {
      onActiveIndexChange(index);
    }
  };

  const renderPillTabs = () => {
    const hasTabs = tabs.length > 0;

    if (!hasTabs) {
      return null;
    }

    return (
      <div
        className={clsx(
          'flex w-full flex-col',
          alignmentClassName,
          overflowContainerClassName,
          additional_css
        )}
      >
        <TabsList
          tabs={tabs}
          ariaLabel={ariaLabel}
          activeIndex={resolvedActiveIndex}
          onSelect={handleSelectTab}
          tabIds={tabIds}
          panelIds={panelIds}
          additional_tab_css={additional_tab_css}
          overflow={overflow}
          compact_icon_spacers={compact_icon_spacers}
        />
        <TabsPanels
          tabs={tabs}
          activeIndex={resolvedActiveIndex}
          tabIds={tabIds}
          panelIds={panelIds}
          keep_panels_mounted={keep_panels_mounted}
          additional_panels_css={additional_panels_css}
          additional_panel_css={additional_panel_css}
        />
      </div>
    );
  };

  return renderPillTabs();
};

export default PillTabs;
