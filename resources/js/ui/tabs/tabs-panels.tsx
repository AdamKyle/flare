import clsx from 'clsx';
import React, { createElement, Fragment } from 'react';

import TabsPanelsProps from 'ui/tabs/types/tabs-panels-props';

const TabsPanels = <PTuple extends readonly object[]>({
  tabs,
  activeIndex,
  tabIds,
  panelIds,
  keep_panels_mounted = false,
  additional_panels_css,
  additional_panel_css,
}: TabsPanelsProps<PTuple>) => {
  const renderPanelContent = (tabIndex: number): React.ReactNode => {
    const tabItem = tabs[tabIndex];

    return (
      <Fragment key={panelIds[tabIndex]}>
        {createElement(tabItem.component, tabItem.props)}
      </Fragment>
    );
  };

  const renderPanel = (tabIndex: number) => {
    const isActive = tabIndex === activeIndex;
    const panelTabIndex = isActive ? 0 : -1;

    return (
      <div
        id={panelIds[tabIndex]}
        role="tabpanel"
        aria-labelledby={tabIds[tabIndex]}
        className={clsx('mt-4 outline-none', additional_panel_css)}
        tabIndex={panelTabIndex}
        hidden={!isActive}
      >
        {renderPanelContent(tabIndex)}
      </div>
    );
  };

  const renderMountedPanel = (tabIndex: number) => {
    return (
      <Fragment key={panelIds[tabIndex]}>{renderPanel(tabIndex)}</Fragment>
    );
  };

  const renderActivePanel = () => {
    return renderPanel(activeIndex);
  };

  const renderMountedPanels = () => {
    return Array.from(tabs.keys()).map(renderMountedPanel);
  };

  const renderPanels = () => {
    if (keep_panels_mounted) {
      return renderMountedPanels();
    }

    return renderActivePanel();
  };

  const renderTabPanels = () => {
    const hasTabs = tabs.length > 0;

    if (!hasTabs) {
      return null;
    }

    return (
      <div className={clsx('w-full', additional_panels_css)}>
        {renderPanels()}
      </div>
    );
  };

  return renderTabPanels();
};

export default TabsPanels;
