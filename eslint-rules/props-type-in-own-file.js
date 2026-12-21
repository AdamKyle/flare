export default {
  meta: {
    type: 'suggestion',
    docs: {
      description: 'Require Props types to live in their own types file, not in a .tsx component file',
    },
    schema: [],
  },
  create(context) {
    if (!context.filename.endsWith('.tsx') || context.filename.includes('/types/')) {
      return {};
    }

    function check(node) {
      if (!node.id.name.endsWith('Props')) {
        return;
      }

      context.report({
        node,
        message: `Move ${node.id.name} into its own file under types/.`,
      });
    }

    return {
      TSTypeAliasDeclaration: check,
      TSInterfaceDeclaration: check,
    };
  },
};
