import React from 'react';
import ReactDOM from 'react-dom/client';

import { Game } from './game';

const rootNode = document.getElementById('game-launcher');

if (rootNode) {
  const root = ReactDOM.createRoot(rootNode);

  root.render(<Game />);
}
