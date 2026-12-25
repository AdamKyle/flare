import ApiErrorAlert from 'api-handler/components/api-error-alert';
import React, { ReactNode } from 'react';
import ReactMarkdown from 'react-markdown';

import LocationDetailBodyProps from './types/location-detail-body-props';
import ReadOnlyItemCardDensity from '../../../game/components/side-peeks/components/items/enums/read-only-item-card-density';
import ReadOnlyItemCard from '../../../game/components/side-peeks/components/items/read-only-item-card';
import { LocationApiMessages } from '../api/enums/location-api-messages';
import { LOCATION_TYPE_LABELS } from '../enums/location-type';

import { Alert } from 'ui/alerts/alert';
import { AlertVariant } from 'ui/alerts/enums/alert-variant';
import Card from 'ui/cards/card';
import Dd from 'ui/dl/dd';
import Dl from 'ui/dl/dl';
import Dt from 'ui/dl/dt';
import InfiniteScroll from 'ui/infinite-scroll/infinite-scroll';
import InfiniteLoader from 'ui/loading-bar/infinite-loader';

const relatedItemButtonClasses =
  'text-danube-700 hover:text-danube-600 dark:text-danube-200 dark:hover:text-danube-100 decoration-danube-400 dark:decoration-danube-500 focus-visible:ring-danube-400 rounded font-medium underline underline-offset-2 focus:outline-none focus-visible:ring-2';

const LocationDetailBody = ({
  location,
  quest_items: questItems,
  on_open_related_item: onOpenRelatedItem,
  on_open_quest_item: onOpenQuestItem,
  on_open_map: onOpenMap,
}: LocationDetailBodyProps): ReactNode => {
  const handleOpenMap = () => {
    onOpenMap?.(location.game_map.id);
  };

  const handleOpenRelatedItem =
    (item: Parameters<typeof onOpenRelatedItem>[0]) => () => {
      onOpenRelatedItem(item);
    };

  const renderMap = (): ReactNode => {
    if (!onOpenMap) {
      return location.game_map.name;
    }

    return (
      <button
        type="button"
        onClick={handleOpenMap}
        className={relatedItemButtonClasses}
      >
        {location.game_map.name}
      </button>
    );
  };

  const renderDropModeNotice = (): ReactNode => {
    if (location.is_cave_of_memories) {
      return (
        <Alert variant={AlertVariant.INFO}>
          Quest Items at the Cave of Memories are tied to Delve survival and
          progression, not ordinary manual fighting.
          {location.hours_to_drop !== null &&
            ` Drops become available after ${location.hours_to_drop} hour(s).`}
          {location.minutes_between_delve_fights !== null &&
            ` Delve fights are available every ${location.minutes_between_delve_fights} minute(s).`}
        </Alert>
      );
    }

    if (location.manual_fighting_only) {
      return (
        <Alert variant={AlertVariant.INFO}>
          These quest items can only drop while manually fighting at this
          location. Auto battle and exploration do not award these
          manual-location quest drops.
        </Alert>
      );
    }

    return null;
  };

  const renderRequiredQuestItem = (): ReactNode => {
    if (!location.required_quest_item) {
      return null;
    }

    const requiredQuestItem = location.required_quest_item;

    return (
      <button
        type="button"
        onClick={handleOpenRelatedItem(requiredQuestItem)}
        className={relatedItemButtonClasses}
      >
        {requiredQuestItem.name}
      </button>
    );
  };

  const renderQuestRewardItem = (): ReactNode => {
    if (!location.quest_reward_item) {
      return null;
    }

    const questRewardItem = location.quest_reward_item;

    return (
      <button
        type="button"
        onClick={handleOpenRelatedItem(questRewardItem)}
        className={relatedItemButtonClasses}
      >
        {questRewardItem.name}
      </button>
    );
  };

  const handleQuestItemsScroll = (event: React.UIEvent<HTMLDivElement>) => {
    const target = event.currentTarget;
    const nearBottom =
      target.scrollHeight - target.scrollTop - target.clientHeight < 100;

    if (nearBottom) {
      questItems.on_end_reached();
    }
  };

  const renderQuestItems = (): ReactNode => {
    if (questItems.loading) {
      return <InfiniteLoader />;
    }

    if (questItems.error) {
      return (
        <ApiErrorAlert
          apiError={
            questItems.error.message ?? LocationApiMessages.LoadQuestItems
          }
        />
      );
    }

    if (questItems.data.length === 0) {
      return null;
    }

    return (
      <InfiniteScroll
        handle_scroll={handleQuestItemsScroll}
        height_class="h-auto max-h-[500px]"
      >
        <div className="flex flex-col gap-2">
          {questItems.data.map((item) => (
            <ReadOnlyItemCard
              key={item.item_id}
              item_id={item.item_id}
              name={item.name}
              description={item.description}
              effect={item.effect}
              usable={item.usable}
              density={ReadOnlyItemCardDensity.COMPACT}
              on_click={() => onOpenQuestItem(item)}
            />
          ))}
          {questItems.is_loading_more && <InfiniteLoader />}
        </div>
      </InfiniteScroll>
    );
  };

  const renderDefinition = (
    label: string,
    value: ReactNode,
    isVisible: boolean
  ): ReactNode => {
    if (!isVisible) {
      return null;
    }

    return (
      <>
        <Dt>{label}</Dt>
        <Dd>{value}</Dd>
      </>
    );
  };

  const renderLocationType = (): ReactNode => {
    if (location.type === null) {
      return null;
    }

    return renderDefinition('Type', LOCATION_TYPE_LABELS[location.type], true);
  };

  const renderDescription = (): ReactNode => {
    if (!location.description) {
      return null;
    }

    return (
      <section>
        <h3 className="text-glacier-900 dark:text-glacier-100 mb-1 text-sm font-semibold">
          Description
        </h3>
        <div className="text-glacier-700 dark:text-glacier-300 min-w-0 text-sm break-words">
          <ReactMarkdown>{location.description}</ReactMarkdown>
        </div>
      </section>
    );
  };

  const renderQuestItemsCard = (): ReactNode => {
    if (location.quest_item_drop_count <= 0) {
      return null;
    }

    return (
      <Card>
        <section>
          <h2 className="text-glacier-900 dark:text-glacier-100 mb-2 text-sm font-semibold">
            Quest Items Dropped Here ({location.quest_item_drop_count})
          </h2>
          {renderDropModeNotice()}
          <div className="mt-2">{renderQuestItems()}</div>
        </section>
      </Card>
    );
  };

  return (
    <div className="flex flex-col gap-6">
      <h1 className="text-glacier-900 dark:text-glacier-100 text-xl font-semibold">
        {location.name}
      </h1>

      <Card>
        <div className="flex flex-col gap-6">
          <section>
            <h2 className="text-glacier-900 dark:text-glacier-100 mb-2 text-sm font-semibold">
              Location Details
            </h2>
            <Dl>
              <Dt>Map</Dt>
              <Dd>{renderMap()}</Dd>
              {renderLocationType()}
              <Dt>Coordinates</Dt>
              <Dd>
                X {location.x}, Y {location.y}
              </Dd>
            </Dl>
          </section>

          {renderDescription()}

          <section>
            <h3 className="text-glacier-900 dark:text-glacier-100 mb-2 text-sm font-semibold">
              Rules
            </h3>
            <Dl>
              {renderDefinition('Is Port', 'Yes', location.is_port)}
              {renderDefinition(
                'Players May Enter',
                'Yes',
                location.can_players_enter
              )}
              {renderDefinition(
                'Auto Battle Allowed',
                'Yes',
                location.can_auto_battle
              )}
              {renderDefinition(
                'Required Quest Item',
                renderRequiredQuestItem(),
                location.required_quest_item !== null
              )}
              {renderDefinition(
                'Quest Reward Item',
                renderQuestRewardItem(),
                location.quest_reward_item !== null
              )}
              {renderDefinition(
                'Hours to Drop',
                location.hours_to_drop,
                location.hours_to_drop !== null
              )}
              {renderDefinition(
                'Minutes Between Delve Fights',
                location.minutes_between_delve_fights,
                location.minutes_between_delve_fights !== null
              )}
            </Dl>
          </section>
        </div>
      </Card>

      {renderQuestItemsCard()}
    </div>
  );
};

export default LocationDetailBody;
