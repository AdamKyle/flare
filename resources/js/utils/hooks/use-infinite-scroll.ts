import React from 'react';

import UseInfiniteScrollDefinition from './definitions/use-infinite-scroll-definition';
import UseInfiniteScrollParams from './definitions/use-infinite-scroll-params';

export const useInfiniteScroll = ({
  on_end_reached,
}: UseInfiniteScrollParams): UseInfiniteScrollDefinition => {
  const handleScroll = (event: React.UIEvent<HTMLDivElement>) => {
    const { scrollTop, scrollHeight, clientHeight } = event.currentTarget;
    if (scrollTop + clientHeight >= scrollHeight - 10) {
      on_end_reached();
    }
  };

  return { handleScroll };
};
