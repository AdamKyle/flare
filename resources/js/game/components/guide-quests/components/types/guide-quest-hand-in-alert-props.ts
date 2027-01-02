import GuideQuestHandInResultDefinition from '../../api/hooks/definitions/guide-quest-hand-in-result-definition';

export default interface GuideQuestHandInAlertProps {
  result: GuideQuestHandInResultDefinition | null;
  on_close: () => void;
}
