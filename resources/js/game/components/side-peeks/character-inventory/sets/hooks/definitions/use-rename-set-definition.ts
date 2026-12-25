export default interface UseRenameSetDefinition {
  is_renaming: boolean;
  is_saving: boolean;
  server_error: string | null;
  startRenaming: () => void;
  stopRenaming: () => void;
  saveSetName: (setName: string) => void;
}
