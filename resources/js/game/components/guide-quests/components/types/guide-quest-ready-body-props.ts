import GuideCardQuestDefinition from '../../types/guide-card-quest-definition';

export default interface GuideQuestReadyBodyProps {
  card: GuideCardQuestDefinition;
  handing_in: boolean;
  on_hand_in: () => void;
}
