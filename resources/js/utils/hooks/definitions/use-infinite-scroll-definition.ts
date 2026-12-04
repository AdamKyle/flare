import React from 'react';

export default interface UseInfiniteScrollDefinition {
  handleScroll: (event: React.UIEvent<HTMLDivElement>) => void;
}
