import React, { MouseEvent } from 'react';

import CardBackProps from './types/card-back-props';

import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import LinkButton from 'ui/buttons/link-button';

const CardBack = ({
  children,
  link_title,
  on_click_link,
  is_active = true,
}: CardBackProps) => {
  const handleActionAreaClick = (event: MouseEvent<HTMLDivElement>) => {
    event.stopPropagation();
  };

  const renderSecondaryAction = () => {
    if (!on_click_link) {
      return null;
    }

    return (
      <div
        className="pointer-events-auto mt-3 flex justify-center pb-1"
        onClick={handleActionAreaClick}
      >
        <LinkButton
          label={link_title}
          variant={ButtonVariant.PRIMARY}
          on_click={on_click_link}
        />
      </div>
    );
  };

  return (
    <div
      className="absolute inset-0 flex h-full flex-col items-center justify-between rounded-t-xl border-x border-t border-gray-900 bg-gray-900 px-4 py-4 text-center text-gray-50 shadow-sm transition-shadow group-hover:shadow-md dark:border-gray-700 dark:bg-gray-700 dark:text-gray-100"
      style={{
        backfaceVisibility: 'hidden',
        WebkitBackfaceVisibility: 'hidden',
        transform: 'rotateY(180deg)',
      }}
      aria-hidden={!is_active}
      inert={!is_active}
    >
      <div className="px-1">{children}</div>

      {renderSecondaryAction()}
    </div>
  );
};

export default CardBack;
