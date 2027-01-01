import { ButtonVariant } from 'ui/buttons/enums/button-variant-enum';

export default interface EmptyStateActionDefinition {
  label: string;
  variant: ButtonVariant;
  on_click: () => void;
}
