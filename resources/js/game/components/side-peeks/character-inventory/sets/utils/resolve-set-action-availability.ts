import SetActionAvailabilityDefinition from '../definitions/set-action-availability-definition';
import SetOptionDefinition from '../definitions/set-options-definition';

export const resolveSetActionAvailability = (
  selectedSet: SetOptionDefinition | null,
  canSaveEquippedGear: boolean
): SetActionAvailabilityDefinition => {
  if (selectedSet === null) {
    return {
      can_equip: false,
      can_unequip: false,
      can_empty: false,
      can_rename: false,
      can_save_equipped: false,
      is_violating_set_rules: false,
    };
  }

  const hasItems = selectedSet.current_slots > 0;
  const isNormalUnequippedSet =
    !selectedSet.equipped && !selectedSet.is_batch_crafting_set;
  const passesSetRules = selectedSet.equippable && selectedSet.is_equippable;

  return {
    can_equip: hasItems && isNormalUnequippedSet && passesSetRules,
    can_unequip: selectedSet.equipped,
    can_empty: hasItems && !selectedSet.equipped && selectedSet.can_empty,
    can_rename: !selectedSet.is_batch_crafting_set,
    can_save_equipped:
      !hasItems && isNormalUnequippedSet && canSaveEquippedGear,
    is_violating_set_rules:
      hasItems && isNormalUnequippedSet && !passesSetRules,
  };
};
