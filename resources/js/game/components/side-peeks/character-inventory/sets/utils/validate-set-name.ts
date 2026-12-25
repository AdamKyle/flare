const MINIMUM_SET_NAME_LENGTH = 5;
const MAXIMUM_SET_NAME_LENGTH = 30;

export const validateSetName = (setName: string): string | null => {
  const trimmedName = setName.trim();

  if (trimmedName.length < MINIMUM_SET_NAME_LENGTH) {
    return `Enter a set name of at least ${MINIMUM_SET_NAME_LENGTH} characters.`;
  }

  if (trimmedName.length > MAXIMUM_SET_NAME_LENGTH) {
    return `Enter a set name of at most ${MAXIMUM_SET_NAME_LENGTH} characters.`;
  }

  return null;
};
