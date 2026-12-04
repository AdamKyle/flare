import AdminRolledGemDefinition from '../api/definitions/admin-rolled-gem-definition';
import {
  AdminRolledGemCardDisplayField,
  AdminRolledGemCardDisplayGroup,
} from '../components/types/admin-rolled-gem-card-props';
import VisibleRolledGemField from '../types/visible-rolled-gem-field';
import VisibleRolledGemGroup from '../types/visible-rolled-gem-group';

const buildVisibleRolledGemFields = (
  roll: AdminRolledGemDefinition,
  fields: AdminRolledGemCardDisplayField[]
): VisibleRolledGemField[] => {
  const visibleFields: VisibleRolledGemField[] = [];

  for (const field of fields) {
    const value = roll[field.rolled_field];

    if (typeof value === 'number' && value > 0) {
      visibleFields.push({ field, value });
    }
  }

  return visibleFields;
};

const buildVisibleRolledGemGroups = (
  roll: AdminRolledGemDefinition,
  displayGroups: AdminRolledGemCardDisplayGroup[]
): VisibleRolledGemGroup[] =>
  displayGroups
    .map((group) => ({
      title: group.title,
      fields: buildVisibleRolledGemFields(roll, group.fields),
    }))
    .filter((group) => group.fields.length > 0);

export default buildVisibleRolledGemGroups;
