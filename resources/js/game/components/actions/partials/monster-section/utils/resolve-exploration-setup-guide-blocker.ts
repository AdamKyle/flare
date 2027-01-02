import ResolveExplorationSetupGuideBlockerParams from './types/resolve-exploration-setup-guide-blocker-params';

const runningMessage = (name: string): string =>
  `We can't show you this while you have ${name} running. Stop it first, then try Show me again.`;

const resultsMessage = (name: string): string =>
  `We can't show you this while your ${name} results are still showing. Close them first, then try Show me again.`;

export const resolveExplorationSetupGuideBlocker = ({
  active_automation_name,
  is_exploration_panel_visible,
  is_delve_panel_visible,
  is_at_delve_location,
}: ResolveExplorationSetupGuideBlockerParams): string | null => {
  if (active_automation_name !== null) {
    return runningMessage(active_automation_name);
  }

  if (is_exploration_panel_visible) {
    return resultsMessage('Exploration');
  }

  if (is_delve_panel_visible) {
    return resultsMessage('Delve');
  }

  if (is_at_delve_location) {
    return "We can't show you this while you are at a Delve location. Move off it first, then try Show me again.";
  }

  return null;
};
