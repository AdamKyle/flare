/**
 * Extract a flat field-name to first-message map from a Laravel 422 validation
 * error response body. Returns an empty object when the shape does not match.
 */
export const parseValidationErrors = (
  data: unknown
): Record<string, string> => {
  if (!data || typeof data !== 'object' || !('errors' in data)) {
    return {};
  }

  const { errors } = data;

  if (!errors || typeof errors !== 'object') {
    return {};
  }

  const fieldErrors: Record<string, string> = {};

  for (const [field, messages] of Object.entries(errors)) {
    if (Array.isArray(messages) && typeof messages[0] === 'string') {
      fieldErrors[field] = messages[0];
    }
  }

  return fieldErrors;
};
