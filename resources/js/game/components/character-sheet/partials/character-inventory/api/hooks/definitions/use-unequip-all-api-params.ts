export default interface UseUnequipAllApiParams {
  character_id: number;
  on_success: (successMessage: string) => void;
}
