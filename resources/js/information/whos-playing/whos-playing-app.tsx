import '../../bootstrap';

import { ApiHandlerProvider } from 'api-handler/components/api-handler-provider';
import React from 'react';
import { createRoot } from 'react-dom/client';

import WhosPlayingPage from './components/whos-playing-page';

const mountElement = document.getElementById('whos-playing-app');

if (mountElement) {
  createRoot(mountElement).render(
    <ApiHandlerProvider>
      <WhosPlayingPage />
    </ApiHandlerProvider>
  );
}
