import React, { ReactNode } from 'react';
import ReactMarkdown from 'react-markdown';

import GuideQuestContentBlocksProps from './types/guide-quest-content-blocks-props';
import { GuideQuestContentBlockDefinition } from '../api/definitions/guide-quest-definition';

const GuideQuestContentBlocks = ({
  blocks,
}: GuideQuestContentBlocksProps): ReactNode => {
  const renderBlockImage = (imageUrl: string | null) => {
    if (!imageUrl) {
      return null;
    }

    return (
      <img
        src={imageUrl}
        alt=""
        className="max-h-72 max-w-full rounded-sm object-contain"
      />
    );
  };

  const renderBlock = (block: GuideQuestContentBlockDefinition) => (
    <div key={block.id} className="space-y-3">
      <ReactMarkdown>{block.content}</ReactMarkdown>
      {renderBlockImage(block.image_url)}
    </div>
  );

  if (!blocks || blocks.length === 0) {
    return null;
  }

  return <>{blocks.map(renderBlock)}</>;
};

export default GuideQuestContentBlocks;
