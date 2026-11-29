import clsx from 'clsx';
import React, { ReactNode } from 'react';

import CardProps from './types/card-props';

const Card = (props: CardProps): ReactNode => {
  return (
    <div
      className={clsx(
        'rounded-sm bg-white dark:bg-gray-800 dark:text-gray-400',
        props.additional_css
      )}
    >
      <div className={clsx('p-3 md:p-4 xl:p-6', props.additional_inner_css)}>
        {props.children}
      </div>
    </div>
  );
};

export default Card;
