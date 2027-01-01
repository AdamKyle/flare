export default interface MonsterFightResultActionsProps {
  has_won_fight: boolean;
  is_disabled: boolean;
  on_attack_again: () => void;
  on_clear: () => void;
}
