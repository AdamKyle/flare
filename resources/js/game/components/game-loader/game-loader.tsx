import { useScreenNavigation } from 'configuration/screen-manager/screen-manager-kit';
import React, { ReactNode, useEffect } from 'react';

import { useGameLoader } from './hooks/use-game-loader';
import { useGuideQuestData } from '../guide-quests/hooks/use-guide-quest-data';
import { hasUnseenGuideQuest } from '../guide-quests/utils/guide-quest-seen-storage';
import { useManageGameLoaderVisibility } from '../hooks/use-manage-game-loader-visibility';

import { useGameData } from 'game-data/hooks/use-game-data';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import ContainerWrapper from 'ui/container/container-wrapper';
import { ProgressBarHeightVariant } from 'ui/loading-bar/enums/progress-bar-height-variant';
import ProgressBar from 'ui/loading-bar/progress-bar';

const GameLoader = (): ReactNode => {
  const { loading, progress, error, data } = useGameLoader();
  const { hideGameLoader } = useManageGameLoaderVisibility();
  const { gameData, setGameData } = useGameData();
  const { data: guideQuestData, initial_load_complete: guideQuestsLoaded } =
    useGuideQuestData();
  const { stackDepth } = useScreenNavigation();

  const characterId = gameData?.character?.id ?? 0;
  const isGuideQuestSettled =
    !guideQuestData?.guide_enabled ||
    !hasUnseenGuideQuest(characterId, guideQuestData.quests) ||
    stackDepth > 0;
  const canShowGame =
    !loading && !error && guideQuestsLoaded && isGuideQuestSettled;

  useEffect(() => {
    if (loading) {
      return;
    }

    setGameData(data);
  }, [loading, data, setGameData]);

  useEffect(() => {
    if (!canShowGame) {
      return;
    }

    hideGameLoader();
  }, [canShowGame, hideGameLoader]);

  if (!loading && error) {
    return (
      <div className="fixed top-0 right-0 bottom-0 left-0 z-50 flex items-center justify-center bg-transparent">
        <ContainerWrapper>
          <Alert variant={AlertVariant.DANGER}>
            <p>{error.message}</p>
          </Alert>
        </ContainerWrapper>
      </div>
    );
  }

  return (
    <div className="fixed top-0 right-0 bottom-0 left-0 z-50 flex items-center justify-center bg-transparent">
      <ContainerWrapper>
        <ProgressBar
          progress={progress}
          label={'Loading Game ...'}
          variant={ProgressBarHeightVariant.MEDIUM}
        />
      </ContainerWrapper>
    </div>
  );
};

export default GameLoader;
