import { ApiHandlerProvider } from 'api-handler/components/api-handler-provider';
import React from 'react';
import { createRoot } from 'react-dom/client';

import WhosPlayingCharacters from './components/whos-playing-characters';
import WhosPlayingSessionLength from './components/whos-playing-session-length';
import WhosPlayingSummary from './components/whos-playing-summary';

const mountElement = document.getElementById('whos-playing-app');

if (mountElement) {
  createRoot(mountElement).render(
    <ApiHandlerProvider>
      <div className="flex flex-col gap-6">
        <WhosPlayingSummary />
        <WhosPlayingCharacters />
        <WhosPlayingSessionLength />
      </div>
    </ApiHandlerProvider>
  );
}
