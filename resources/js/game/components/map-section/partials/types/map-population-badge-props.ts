export default interface MapPopulationBadgeProps {
  map_name: string;
  online_count: number;
  loading: boolean;
  error_message: string | null;
  on_open_map_players: () => void;
}
