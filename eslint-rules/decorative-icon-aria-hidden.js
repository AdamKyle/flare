const ICON_CLASS = /(^|\s)(fa[srlbd]?|fa-[a-z-]+|ra|ra-[a-z-]+)(\s|$)/;

export default {
  meta: {
    type: 'problem',
    docs: {
      description: 'Require aria-hidden or an accessible name on Font Awesome and RPG Awesome icons',
    },
    schema: [],
  },
  create(context) {
    return {
      JSXOpeningElement(node) {
        if (node.name.type !== 'JSXIdentifier' || node.name.name !== 'i') {
          return;
        }

        const attributeNames = node.attributes
          .filter((attribute) => attribute.type === 'JSXAttribute')
          .map((attribute) => attribute.name.name);

        if (
          attributeNames.includes('aria-hidden') ||
          attributeNames.includes('aria-label') ||
          attributeNames.includes('aria-labelledby')
        ) {
          return;
        }

        const className = node.attributes.find(
          (attribute) => attribute.type === 'JSXAttribute' && attribute.name.name === 'className'
        );

        if (!className || !className.value || className.value.type !== 'Literal') {
          return;
        }

        if (!ICON_CLASS.test(String(className.value.value))) {
          return;
        }

        context.report({
          node,
          message: 'Icons need aria-hidden="true" when decorative, or an aria-label when they carry meaning.',
        });
      },
    };
  },
};
