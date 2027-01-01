import clsx from 'clsx';
import { useScreenNavigation } from 'configuration/screen-manager/screen-manager-kit';
import { ScreenHost } from 'configuration/screen-manager/screen-manager-kit';
import { motion } from 'framer-motion';
import React from 'react';

import MobileNav from './components/actions/components/mobile-nav-bar/mobile-nav';
import GameChat from './components/chat-section/game-chat';
import { GameCard } from './components/game-card';
import ScreenBindingHost from '../screen-manager/screen-binding-host';
import GameLoader from './components/game-loader/game-loader';
import { useGameLoaderVisibility } from './components/hooks/use-game-loader-visibility';
import { gameScreenBindings } from './screen-bindings';

const GameSection = () => {
  const { showGameLoader } = useGameLoaderVisibility();
  const { stackDepth } = useScreenNavigation();

  const hasStackedScreen = stackDepth > 0;
  const gameCardOpacity = hasStackedScreen ? 0 : 1;

  if (showGameLoader) {
    return <GameLoader />;
  }

  const renderGameChatAndNav = () => {
    return (
      <>
        <div
          className={clsx(
            'mx-auto w-full lg:w-[min(100%-2rem,90rem)] dark:rounded-sm dark:border dark:border-gray-700 dark:p-3',
            {
              'mt-4': hasStackedScreen,
            }
          )}
        >
          <GameChat />
        </div>
        <MobileNav />
      </>
    );
  };

  const renderShell = () => {
    return (
      <div className="mobile-shell">
        <ScreenBindingHost bindings={gameScreenBindings} />

        <div className="grid">
          <div className="relative z-10 col-start-1 row-start-1">
            <motion.div
              className={clsx({
                'pointer-events-none absolute inset-0': hasStackedScreen,
              })}
              animate={{ opacity: gameCardOpacity }}
              aria-hidden={hasStackedScreen}
            >
              <GameCard />
            </motion.div>
          </div>

          <div className="col-start-1 row-start-1">
            <ScreenHost />
          </div>
        </div>

        {renderGameChatAndNav()}
      </div>
    );
  };

  return renderShell();
};

export default GameSection;
