export default interface DestroyAlchemyActionsProps {
  character_id: number;
  slot_id: number | null;
  item_name: string | null;
  on_destroyed: (successMessage: string) => void;
}
