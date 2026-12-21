export default {
  meta: {
    type: 'suggestion',
    docs: {
      description: 'Require named event handlers instead of inline functions in JSX on* props',
    },
    schema: [],
  },
  create(context) {
    return {
      JSXAttribute(node) {
        if (node.name.type !== 'JSXIdentifier' || !/^on[A-Z]/.test(node.name.name)) {
          return;
        }

        if (!node.value || node.value.type !== 'JSXExpressionContainer') {
          return;
        }

        const expressionType = node.value.expression.type;

        if (expressionType !== 'ArrowFunctionExpression' && expressionType !== 'FunctionExpression') {
          return;
        }

        context.report({
          node,
          message: `Pass a named handler to ${node.name.name} instead of an inline function.`,
        });
      },
    };
  },
};
