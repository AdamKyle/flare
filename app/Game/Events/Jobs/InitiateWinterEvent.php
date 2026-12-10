<?php

namespace App\Game\Events\Jobs;

use App\Flare\Models\Event;
use App\Flare\Models\GameMap;
use App\Flare\Models\GlobalEventGoal;
use App\Flare\Models\ScheduledEvent;
use App\Game\Core\Events\GameProgressionChanged;
use App\Game\Events\Services\EventSchedulerService;
use App\Game\Events\Services\ScheduledEventDispatchService;
use App\Game\Events\Values\EventType;
use App\Game\Events\Values\GlobalEventForEventTypeValue;
use App\Game\Events\Values\ScheduledEventStatus;
use App\Game\Maps\Values\MapName;
use App\Game\Messages\Events\GlobalMessageEvent;
use App\Game\Quests\Services\BuildQuestCacheService;
use Carbon\Carbon;
use Facades\App\Game\Core\Handlers\AnnouncementHandler;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class InitiateWinterEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $eventId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $eventId)
    {
        $this->eventId = $eventId;
    }

    public function handle(
        BuildQuestCacheService $buildQuestCacheService,
        EventSchedulerService $eventSchedulerService,
        ScheduledEventDispatchService $scheduledEventDispatchService,
    ): void {
        $scheduledEvent = ScheduledEvent::find($this->eventId);

        if (is_null($scheduledEvent) || ! $scheduledEvent->status()->isQueued()) {
            return;
        }

        $scheduledEvent->applyStatus(ScheduledEventStatus::STARTING);

        try {
            if (Event::where('scheduled_event_id', $scheduledEvent->id)->exists()) {
                $scheduledEvent->applyStatus(ScheduledEventStatus::RUNNING);

                return;
            }

            $createdEvent = Event::create([
                'type' => EventType::WINTER_EVENT,
                'started_at' => $scheduledEvent->start_date,
                'ends_at' => $scheduledEvent->end_date,
                'scheduled_event_id' => $scheduledEvent->id,
            ]);

            event(new GlobalMessageEvent('A winter chill sets over you. You turn and see the gates to the Ice Queens Realm is open. Do you dare enter? (Players just have to traverse to the new plane, you can do with this the traverse on desktop or Map Movement -> Traverse on Mobile.)'));

            AnnouncementHandler::createAnnouncement('winter_event', $createdEvent);

            $this->kickOffGlobalEventGoal($createdEvent);

            GameProgressionChanged::dispatch();

            event(new GlobalMessageEvent('Players who have Guide Quests enabled will also see a set of new quests to introduce them to the Winter Event. These are geared at new and existing players.'));

            $buildQuestCacheService->buildQuestCache(true);

            $eventSchedulerService->createRaidEventsForScheduledEventWith($scheduledEvent);

            $this->scheduleNextYearsEvent($scheduledEvent);

            $scheduledEvent->applyStatus(ScheduledEventStatus::RUNNING);
        } catch (Throwable $throwable) {
            $scheduledEvent->applyStatus(ScheduledEventStatus::FAILED);

            throw $throwable;
        }

        $this->dispatchWaitingChildren($scheduledEvent, $scheduledEventDispatchService);
    }

    public function kickOffGlobalEventGoal(Event $event): void
    {
        $globalEventGoalData = GlobalEventForEventTypeValue::returnGlobalEventInfoForSeasonalEvents(EventType::WINTER_EVENT);
        $globalEventGoalData['event_id'] = $event->id;

        GlobalEventGoal::create($globalEventGoalData);

        $gameMap = GameMap::where('name', MapName::ICE_PLANE->value)->first();

        event(new GlobalMessageEvent('While on the The Ice Plane, characters who kill: ANY CREATURE in either manual or exploration, will increase the new: Global Event Goal. Players will be rewarded with random Corrupted Ice Gear when specific milestones are reached.'));

        event(new GlobalMessageEvent('Players can participate by going to the map: '.$gameMap->name.
            ' via Traverse (under the map for desktop, under the map inside Map Movement action drop down for mobile)'.' '.
            'And completing either Fighting monsters, Crafting: Weapons, Spells, Armour and Rings or enchanting the already crafted items.'.
            ' You can see the event goal for the map specified by being on the map and clicking the Event Goal tab from the map.'));
    }

    private function dispatchWaitingChildren(ScheduledEvent $scheduledEvent, ScheduledEventDispatchService $scheduledEventDispatchService): void
    {
        $scheduledEvent->children()->where('status', ScheduledEventStatus::SCHEDULED)->each(function (ScheduledEvent $child) use ($scheduledEventDispatchService) {
            $scheduledEventDispatchService->dispatch($child, now());
        });
    }

    private function scheduleNextYearsEvent(ScheduledEvent $scheduledEvent): void
    {
        $raidsForEvent = $scheduledEvent->raids_for_event;
        $shiftedRaidsForEvent = null;

        if (! is_null($raidsForEvent)) {
            $shiftedRaidsForEvent = array_map(function ($raidForEvent) {
                return array_merge($raidForEvent, [
                    'start_date' => Carbon::parse($raidForEvent['start_date'])->addYear()->format('Y-m-d\TH:i:s.u\Z'),
                    'end_date' => Carbon::parse($raidForEvent['end_date'])->addYear()->format('Y-m-d\TH:i:s.u\Z'),
                ]);
            }, $raidsForEvent);
        }

        ScheduledEvent::create([
            'event_type' => $scheduledEvent->event_type,
            'raid_id' => $scheduledEvent->raid_id,
            'start_date' => $scheduledEvent->start_date->copy()->addYear(),
            'end_date' => $scheduledEvent->end_date->copy()->addYear(),
            'description' => $scheduledEvent->description,
            'raids_for_event' => $shiftedRaidsForEvent,
        ]);
    }
}
