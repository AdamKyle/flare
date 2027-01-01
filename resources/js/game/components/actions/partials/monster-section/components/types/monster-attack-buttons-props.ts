import { AttackType } from '../../enums/attack-type';

export default interface MonsterAttackButtonsProps {
  is_disabled: boolean;
  on_attack: (attackType: AttackType) => void;
}
