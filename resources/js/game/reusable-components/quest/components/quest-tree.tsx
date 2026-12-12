import React, { ReactNode, useMemo } from 'react';

import QuestCard from './quest-card';
import QuestTreeNode from './quest-tree-node';
import QuestTreeNodeData from '../types/quest-tree-node-data';
import QuestTreeProps from '../types/quest-tree-props';
import { buildQuestTreeData } from '../utils/build-quest-tree-data';

import TreeNodeDefinition from 'ui/tree/definitions/tree-node-definition';
import TreeMobileMode from 'ui/tree/enums/tree-mobile-mode';
import Tree from 'ui/tree/tree';

const QuestTree = ({
  quests,
  completed_quest_ids: completedQuestIdsList,
  navigation,
  mobile_mode: mobileMode,
  accessibility_label: accessibilityLabel,
}: QuestTreeProps): ReactNode => {
  const completedQuestIds = useMemo(
    () => new Set(completedQuestIdsList),
    [completedQuestIdsList]
  );

  const treeData = useMemo(
    () => buildQuestTreeData(quests, completedQuestIds),
    [quests, completedQuestIds]
  );

  const defaultFocusNodeId = useMemo(() => {
    if (mobileMode !== TreeMobileMode.ONLY_WHATS_AVAILABLE) {
      return undefined;
    }

    return treeData.nodes.find((node) => node.is_available)?.id;
  }, [mobileMode, treeData.nodes]);

  const handleActivate = (
    node: TreeNodeDefinition<QuestTreeNodeData>
  ): void => {
    navigation?.on_open_quest?.(node.data.quest.id);
  };

  const nodeActivateHandler = navigation?.on_open_quest
    ? handleActivate
    : undefined;

  const renderNode = (
    node: TreeNodeDefinition<QuestTreeNodeData>
  ): ReactNode => (
    <QuestTreeNode quest={node.data.quest} state={node.data.state} />
  );

  const renderListNode = (
    node: TreeNodeDefinition<QuestTreeNodeData>
  ): ReactNode => (
    <QuestCard
      quest_id={node.data.quest.id}
      name={node.data.quest.name}
      state={node.data.state}
      npc_name={node.data.quest.npc?.name}
      child_count={node.data.quest.children.length}
    />
  );

  return (
    <Tree<QuestTreeNodeData>
      nodes={treeData.nodes}
      branches={treeData.branches}
      render_node={renderNode}
      render_list_node={renderListNode}
      on_node_activate={nodeActivateHandler}
      accessibility_label={accessibilityLabel}
      mobile_mode={mobileMode}
      default_focus_node_id={defaultFocusNodeId}
      default_zoom={0.7}
      available_empty_state={
        <p className="text-glacier-600 dark:text-glacier-400 text-sm">
          No Quests are currently available.
        </p>
      }
    />
  );
};

export default QuestTree;
