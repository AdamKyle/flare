export default interface UseManageSkillsVisibilityDefinition {
  showSkills: boolean;
  selectedSkillId: number | null;
  openSkills: (skillId?: number) => void;
  closeSkills: () => void;
}
