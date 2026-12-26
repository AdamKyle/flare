import React, { ReactNode, useEffect, useRef } from 'react';

import ExplorationCharacterProgress from './exploration-character-progress';
import ExplorationCombatSummarySection from './exploration-combat-summary-section';
import ExplorationCurrenciesSection from './exploration-currencies-section';
import ExplorationDetailSection from './exploration-detail-section';
import ExplorationElapsedTime from './exploration-elapsed-time';
import ExplorationProgressSection from './exploration-progress-section';
import { GuideWalkthroughEvent } from '../../../../../guide-quests/walkthrough/enums/guide-walkthrough-event';
import { useGuideTarget } from '../../../../../guide-quests/walkthrough/hooks/use-guide-target';
import { useGuideWalkthroughEventEmitter } from '../../../../../guide-quests/walkthrough/hooks/use-guide-walkthrough-event-emitter';
import { GuideTargets } from '../../../../../guide-quests/walkthrough/registry/guide-targets';
import { useDismissExplorationEnded } from '../api/hooks/use-dismiss-exploration-ended';
import { useStopExploration } from '../api/hooks/use-stop-exploration';
import ExplorationLogPanelProps from '../types/exploration-log-panel-props';
import { formatExplorationDuration } from '../utils/format-exploration-duration';
import { resolveExplorationAttackTypeLabel } from '../utils/resolve-exploration-attack-type-label';
import { resolveExplorationPhaseStatus } from '../utils/resolve-exploration-phase-status';
import { resolveExplorationStopReasonLabel } from '../utils/resolve-exploration-stop-reason-label';

import { formatNumberWithCommas } from 'game-utils/format-number';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Button from 'ui/buttons/button';
import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';

const ExplorationLogPanel = ({
  character_id: characterId,
  output,
  state,
  on_stopped: onStopped,
  on_dismissed: onDismissed,
}: ExplorationLogPanelProps): ReactNode => {
  const guideWalkthroughEventEmitter = useGuideWalkthroughEventEmitter();
  const livePanelGuideTarget = useGuideTarget(
    GuideTargets.EXPLORATION_LIVE_PANEL
  );
  const emittedFightLogIdRef = useRef<number | null>(null);
  const {
    loading: stopping,
    error: stopError,
    stop,
  } = useStopExploration(characterId);
  const {
    loading: dismissing,
    error: dismissError,
    dismiss,
  } = useDismissExplorationEnded(characterId);

  const isActive = state === 'active';
  const heading = isActive ? 'Exploration' : 'Exploration Ended';
  const runStatus = isActive ? 'Running' : 'Ended';
  const timeLabel = isActive ? 'Elapsed' : 'Duration';
  const hasCurrentMonster = isActive && Boolean(output.monster.name);
  const hasRoundCreatures = isActive && output.current_round_creatures > 0;
  const phaseStatus = resolveExplorationPhaseStatus(
    output.phase,
    output.current_round_creatures
  );

  useEffect(() => {
    if (output.fights <= 0 || emittedFightLogIdRef.current === output.id) {
      return;
    }

    emittedFightLogIdRef.current = output.id;
    guideWalkthroughEventEmitter.emit(
      GuideWalkthroughEvent.EXPLORATION_FIGHT_COMPLETED,
      undefined
    );
  }, [guideWalkthroughEventEmitter, output.fights, output.id]);

  const handleCancel = async (): Promise<void> => {
    const stopped = await stop();

    if (stopped) {
      onStopped();
    }
  };

  const handleDismiss = async (): Promise<void> => {
    const result = await dismiss();

    if (result) {
      onDismissed();
    }
  };

  const renderActiveStatus = () => {
    if (!isActive) {
      return null;
    }

    return (
      <>
        <p role="status" aria-live="polite" className="text-sm font-medium">
          {phaseStatus}
        </p>
        <Alert variant={AlertVariant.INFO}>
          You are currently busy with Exploration automation.
        </Alert>
      </>
    );
  };

  const renderTime = () => {
    if (!isActive) {
      return formatExplorationDuration(output.duration);
    }

    return (
      <ExplorationElapsedTime
        started_at={output.started_at}
        ended_at={output.ended_at}
      />
    );
  };

  const renderCurrentMonster = () => {
    if (!hasCurrentMonster) {
      return null;
    }

    return (
      <>
        <Dt>Current Monster</Dt>
        <Dd>{output.monster.name}</Dd>
      </>
    );
  };

  const renderRoundCreatures = () => {
    if (!hasRoundCreatures) {
      return null;
    }

    return (
      <>
        <Dt>Creatures This Round</Dt>
        <Dd>{formatNumberWithCommas(output.current_round_creatures)}</Dd>
      </>
    );
  };

  const renderStopReason = () => {
    if (isActive || !output.stopped_reason) {
      return null;
    }

    return (
      <>
        <Dt>Reason</Dt>
        <Dd>{resolveExplorationStopReasonLabel(output.stopped_reason)}</Dd>
      </>
    );
  };

  const renderError = (message: string | null) => {
    if (!message) {
      return null;
    }

    return <Alert variant={AlertVariant.DANGER}>{message}</Alert>;
  };

  const renderAction = () => {
    if (isActive) {
      return (
        <Button
          label="Cancel Exploration"
          variant={ButtonVariant.DANGER}
          additional_css="w-full"
          disabled={stopping}
          aria_busy={stopping}
          on_click={handleCancel}
        />
      );
    }

    return (
      <Button
        label="Dismiss"
        variant={ButtonVariant.PRIMARY}
        additional_css="w-full"
        disabled={dismissing}
        aria_busy={dismissing}
        on_click={handleDismiss}
      />
    );
  };

  return (
    <div className="space-y-3" {...livePanelGuideTarget}>
      <div className="flex items-center justify-between gap-3">
        <h3 className="text-lg font-semibold">{heading}</h3>
        <p
          role="status"
          aria-live="polite"
          className="text-regent-st-blue-700 dark:text-regent-st-blue-300 shrink-0 text-sm font-semibold"
        >
          {runStatus}
        </p>
      </div>

      {renderActiveStatus()}

      <ExplorationDetailSection title="Status">
        <Dl>
          <Dt>Attack Type</Dt>
          <Dd>{resolveExplorationAttackTypeLabel(output.attack_type)}</Dd>
          <Dt>{timeLabel}</Dt>
          <Dd>{renderTime()}</Dd>
          {renderCurrentMonster()}
          {renderRoundCreatures()}
          {renderStopReason()}
        </Dl>
      </ExplorationDetailSection>

      <ExplorationDetailSection title="Character Progress">
        <ExplorationCharacterProgress />
      </ExplorationDetailSection>

      <ExplorationProgressSection
        chart_points={output.chart_points}
        totals={output.totals}
      />

      <ExplorationCurrenciesSection
        chart_points={output.chart_points}
        currencies={output.currencies}
      />

      <ExplorationCombatSummarySection
        chart_points={output.chart_points}
        damage={output.damage}
        healing={output.healing}
        blocked={output.blocked}
      />

      {renderError(stopError)}
      {renderError(dismissError)}

      {renderAction()}
    </div>
  );
};

export default ExplorationLogPanel;
