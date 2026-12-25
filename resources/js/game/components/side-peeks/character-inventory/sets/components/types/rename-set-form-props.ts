export default interface RenameSetFormProps {
  current_name: string;
  is_saving: boolean;
  server_error: string | null;
  on_save: (setName: string) => void;
  on_cancel: () => void;
}
