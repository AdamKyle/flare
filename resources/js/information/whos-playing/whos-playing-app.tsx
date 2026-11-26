import { ApiHandlerProvider } from 'api-handler/components/api-handler-provider';
import React from 'react';
import { createRoot } from 'react-dom/client';

import WhosPlayingSummary from './components/whos-playing-summary';

const mountElement = document.getElementById('whos-playing-app');

if (mountElement) {
  createRoot(mountElement).render(
    <ApiHandlerProvider>
      <WhosPlayingSummary />
    </ApiHandlerProvider>
  );
}
