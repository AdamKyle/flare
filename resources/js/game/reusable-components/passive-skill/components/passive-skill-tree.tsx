import clsx from 'clsx';
import React, { ReactNode, useMemo } from 'react';

import { CardVariant } from '../../cards/enums/variant-card-variant';
import {
  secondaryTextVariantStyles,
  variantStyles,
} from '../../cards/styles/variant-card/variant-styles';
import PassiveSkillTreeNodeData from '../types/passive-skill-tree-node-data';
import PassiveSkillTreeProps from '../types/passive-skill-tree-props';
import { buildPassiveSkillTreeData } from '../utils/build-passive-skill-tree-data';

import TreeNodeDefinition from 'ui/tree/definitions/tree-node-definition';
import TreeMobileMode from 'ui/tree/enums/tree-mobile-mode';
import Tree from 'ui/tree/tree';

const PassiveSkillTree = ({
  passive_skills: passiveSkills,
  effect_label: effectLabel,
  on_activate: onActivate,
}: PassiveSkillTreeProps): ReactNode => {
  const treeData = useMemo(
    () => buildPassiveSkillTreeData(passiveSkills, effectLabel),
    [passiveSkills, effectLabel]
  );

  const secondaryTextStyles = secondaryTextVariantStyles(
    CardVariant.PASSIVE_SKILL
  );

  const handleActivate = (
    node: TreeNodeDefinition<PassiveSkillTreeNodeData>
  ): void => {
    onActivate?.(node.data.passive_skill.id);
  };

  const renderNode = (
    node: TreeNodeDefinition<PassiveSkillTreeNodeData>
  ): ReactNode => {
    const passiveSkill = node.data.passive_skill;

    return (
      <span
        className={clsx(
          variantStyles(CardVariant.PASSIVE_SKILL),
          'flex h-full w-full items-start gap-3 p-4'
        )}
      >
        <i className="ra ra-book text-2xl" aria-hidden="true" />
        <span className="flex min-w-0 flex-1 flex-col gap-1">
          <span className="text-sm font-semibold break-words">
            {passiveSkill.name}
          </span>
          <span className={`text-xs ${secondaryTextStyles}`}>
            {node.data.effect_label}
          </span>
          {passiveSkill.unlocks_at_level && (
            <span className={`text-xs ${secondaryTextStyles}`}>
              Unlocks At Level: {passiveSkill.unlocks_at_level}
            </span>
          )}
        </span>
      </span>
    );
  };

  const emptyState = (
    <p className="text-sm text-gray-700 dark:text-gray-400">
      No Passive Skills are available.
    </p>
  );

  const nodeActivateHandler = onActivate ? handleActivate : undefined;

  return (
    <Tree<PassiveSkillTreeNodeData>
      nodes={treeData.nodes}
      branches={treeData.branches}
      render_node={renderNode}
      render_list_node={renderNode}
      on_node_activate={nodeActivateHandler}
      accessibility_label="Passive Skill tree"
      mobile_mode={TreeMobileMode.ONLY_WHATS_AVAILABLE}
      empty_state={emptyState}
      available_empty_state={emptyState}
      default_zoom={0.8}
    />
  );
};

export default PassiveSkillTree;
