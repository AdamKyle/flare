export default interface WhosPlayingCharacterDefinition {
  name: string;
  level: number;
  map: string | null;
  currently_exploring: boolean;
  duration: number;
  last_activity: string;
  is_idle?: boolean;
}
