import EmptyStateActionDefinition from './empty-state-action-definition';

export default interface EmptyStateProps {
  icon_class: string;
  title: string;
  text: string;
  actions?: EmptyStateActionDefinition[];
}
