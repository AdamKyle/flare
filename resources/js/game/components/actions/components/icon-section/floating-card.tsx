import clsx from 'clsx';
import React from 'react';

import { FloatingCardHeaderVariant } from './enums/floating-card-header-variant';
import {
  floatingCardBorderStyles,
  floatingCardCloseIconStyles,
  floatingCardHeaderStyles,
} from './styles/floating-card-styles';
import FloatingCardProps from './types/floating-card-props';

const FloatingCard = (props: FloatingCardProps) => {
  const headerVariant =
    props.header_variant ?? FloatingCardHeaderVariant.DEFAULT;
  const isSuccess = headerVariant === FloatingCardHeaderVariant.SUCCESS;

  const renderBackButton = () => {
    if (!props.back_action) {
      return null;
    }

    return (
      <button
        type="button"
        className="flex h-9 w-9 items-center justify-center rounded-full border-none bg-transparent p-0 text-gray-700 transition-colors duration-200 ease-in-out hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-gray-600 focus-visible:ring-offset-2 focus-visible:ring-offset-gray-400 focus-visible:outline-none dark:text-gray-300 dark:hover:bg-gray-700 dark:focus-visible:ring-gray-300 dark:focus-visible:ring-offset-gray-800"
        onClick={props.back_action}
        aria-label="Go back"
        title="Go back"
      >
        <span className="sr-only">Go back</span>
        <i className="fas fa-arrow-left text-lg" aria-hidden="true"></i>
      </button>
    );
  };

  const renderSuccessBadge = () => {
    if (!isSuccess) {
      return null;
    }

    return (
      <span className="flex h-7 w-7 items-center justify-center rounded-full bg-white text-emerald-700 dark:bg-white dark:text-emerald-800">
        <i className="fas fa-check" aria-hidden="true" />
      </span>
    );
  };

  return (
    <div
      className={clsx(
        'z-20 w-full max-w-[40rem] rounded-md border text-black shadow-lg lg:max-w-none dark:text-gray-300',
        floatingCardBorderStyles(headerVariant)
      )}
    >
      <div
        className={clsx(
          'flex items-center justify-between border-b-2 px-4 py-3',
          floatingCardHeaderStyles(headerVariant)
        )}
      >
        <div className="flex items-center gap-2">
          {renderBackButton()}
          {renderSuccessBadge()}
          <h3 className="mb-0 text-lg font-semibold">{props.title}</h3>
        </div>
        <button
          type="button"
          className="transform cursor-pointer border-none bg-transparent p-0 transition-all duration-300 ease-in-out hover:scale-105"
          onClick={props.close_action}
          aria-label="Close"
          data-guide-target={props.close_button_data_guide_target}
        >
          <i
            className={clsx(
              'fas fa-times-circle rounded-full p-1 text-lg',
              floatingCardCloseIconStyles(headerVariant)
            )}
            aria-hidden="true"
          ></i>
        </button>
      </div>
      <div className="bg-gray-200 p-4 dark:bg-gray-700">{props.children}</div>
    </div>
  );
};

export default FloatingCard;
