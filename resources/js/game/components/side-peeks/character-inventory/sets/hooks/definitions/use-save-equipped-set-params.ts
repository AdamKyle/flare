export default interface UseSaveEquippedSetParams {
  character_id: number;
  has_equipped_items: boolean;
  is_set_equipped: boolean;
  on_success: (successMessage: string) => void;
}
