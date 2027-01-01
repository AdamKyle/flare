import ExplorationLogOutputDefinition from './exploration-log-output-definition';

export default interface ExplorationResultsCardProps {
  output: ExplorationLogOutputDefinition;
  active_index: number;
  on_active_index_change: (index: number) => void;
}
