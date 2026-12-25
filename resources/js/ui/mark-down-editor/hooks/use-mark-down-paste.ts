import { TRANSFORMERS } from '@lexical/markdown';
import { useMemo } from 'react';

export const useMarkdownPaste = () => {
  const transformers = useMemo(() => {
    return TRANSFORMERS.filter((transformer) => {
      const dependencies =
        'dependencies' in transformer ? transformer.dependencies : [];
      const typeName = transformer.type.toLowerCase();

      if (
        dependencies.some((dependency) =>
          String(dependency).toLowerCase().includes('code')
        )
      ) {
        return false;
      }

      if (typeName.includes('code')) {
        return false;
      }

      return !typeName.includes('strikethrough');
    });
  }, []);

  return {
    transformers,
  };
};
