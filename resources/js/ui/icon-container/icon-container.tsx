import React, { ReactNode } from 'react';

import IconContainerProps from './types/icon-container-props';

const IconContainer = (props: IconContainerProps): ReactNode => {
  return (
    <div className="mt-4 hidden w-full items-center justify-between space-y-0 sm:flex md:mx-auto lg:mx-0 lg:mt-3 lg:w-auto lg:flex-col lg:items-start lg:justify-start lg:space-y-2">
      <div className="grid w-full grid-cols-3 gap-2 lg:flex lg:w-auto lg:flex-col lg:gap-0 lg:space-y-2">
        {props.children}
      </div>
    </div>
  );
};

export default IconContainer;
