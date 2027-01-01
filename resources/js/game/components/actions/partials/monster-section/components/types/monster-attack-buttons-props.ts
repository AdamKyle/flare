import { AttackType } from '../../enums/attack-type';

export default interface MonsterAttackButtonsProps {
  is_disabled: boolean;
  last_attack_type: AttackType | null;
  on_attack: (attackType: AttackType) => void;
}
