export default interface DangerConfirmActionProps {
  button_label: string;
  warning: string;
  is_loading: boolean;
  error_message: string | null;
  on_confirm: () => void;
}
