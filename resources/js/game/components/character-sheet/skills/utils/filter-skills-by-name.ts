import CharacterSkillDefinition from '../api/definitions/character-skill-definition';

export const filterSkillsByName = (
  skills: CharacterSkillDefinition[],
  searchText: string
): CharacterSkillDefinition[] => {
  const normalizedSearch = searchText.trim().toLowerCase();

  if (normalizedSearch === '') {
    return skills;
  }

  return skills.filter((skill) =>
    skill.name.toLowerCase().includes(normalizedSearch)
  );
};
