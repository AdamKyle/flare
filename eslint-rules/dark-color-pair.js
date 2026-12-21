const COLOR_UTILITY = /(?:^|\s)(bg|text|border|ring|divide)-[a-z]+-\d{2,3}(?=\s|$)/g;

export default {
  meta: {
    type: 'suggestion',
    docs: {
      description: 'Require a dark: pair for every color utility in a className string',
    },
    schema: [],
  },
  create(context) {
    function check(node, classes) {
      const prefixes = new Set();

      for (const match of classes.matchAll(COLOR_UTILITY)) {
        prefixes.add(match[1]);
      }

      for (const prefix of prefixes) {
        if (classes.includes(`dark:${prefix}-`)) {
          continue;
        }

        context.report({
          node,
          message: `Add a dark: pair for the ${prefix}- color in this className.`,
        });
      }
    }

    return {
      JSXAttribute(node) {
        if (node.name.name !== 'className' || !node.value) {
          return;
        }

        if (node.value.type === 'Literal') {
          check(node, String(node.value.value));

          return;
        }

        if (node.value.type !== 'JSXExpressionContainer') {
          return;
        }

        const expression = node.value.expression;

        if (expression.type === 'Literal') {
          check(node, String(expression.value));

          return;
        }

        if (expression.type === 'TemplateLiteral') {
          check(node, expression.quasis.map((quasi) => quasi.value.cooked).join(' '));
        }
      },
    };
  },
};
