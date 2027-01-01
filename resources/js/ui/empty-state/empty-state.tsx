import clsx from 'clsx';
import React, { ReactNode } from 'react';

import EmptyStateActionDefinition from './types/empty-state-action-definition';
import EmptyStateProps from './types/empty-state-props';

import Button from 'ui/buttons/button';

const EmptyState = ({
  icon_class,
  title,
  text,
  actions = [],
}: EmptyStateProps): ReactNode => {
  const hasActions = actions.length > 0;

  const renderAction = (action: EmptyStateActionDefinition): ReactNode => (
    <Button
      key={action.label}
      label={action.label}
      variant={action.variant}
      on_click={action.on_click}
      additional_css="w-full"
    />
  );

  const renderActions = (): ReactNode => {
    if (!hasActions) {
      return null;
    }

    return (
      <div className="flex w-full max-w-xs flex-col gap-2">
        {actions.map(renderAction)}
      </div>
    );
  };

  return (
    <div
      role="status"
      className="flex flex-col items-center justify-center gap-3 px-6 py-8 text-center"
    >
      <div className="flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
        <i className={clsx(icon_class, 'text-2xl')} aria-hidden="true" />
      </div>
      <h3 className="text-lg font-semibold text-gray-900 dark:text-gray-100">
        {title}
      </h3>
      <p className="max-w-xs text-sm text-gray-700 dark:text-gray-300">
        {text}
      </p>
      {renderActions()}
    </div>
  );
};

export default EmptyState;
