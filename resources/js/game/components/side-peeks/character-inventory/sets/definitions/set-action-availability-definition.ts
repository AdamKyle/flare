export default interface SetActionAvailabilityDefinition {
  can_equip: boolean;
  can_unequip: boolean;
  can_empty: boolean;
  can_rename: boolean;
  can_save_equipped: boolean;
  is_violating_set_rules: boolean;
}
