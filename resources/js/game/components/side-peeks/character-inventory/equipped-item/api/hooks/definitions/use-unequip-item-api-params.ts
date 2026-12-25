export default interface UseUnequipItemApiParams {
  character_id: number;
  on_success: (successMessage: string) => void;
}
