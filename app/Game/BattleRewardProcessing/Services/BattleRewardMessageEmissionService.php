<?php

namespace App\Game\BattleRewardProcessing\Services;

use App\Flare\Models\CharacterBattleRewardRequest;
use App\Flare\Models\CharacterBattleRewardRequestMessage;
use App\Game\BattleRewardProcessing\Enums\BattleRewardStepName;
use App\Game\BattleRewardProcessing\Events\BattleRewardProgressionUpdated;
use App\Game\Messages\Builders\ServerMessageBuilder;
use App\Game\Messages\Types\CharacterMessageTypes;
use Closure;

class BattleRewardMessageEmissionService
{
    /**
     * @param BattleRewardMessageOutboxService $battleRewardMessageOutboxService
     * @param ServerMessageBuilder $serverMessageBuilder
     */
    public function __construct(
        private readonly BattleRewardMessageOutboxService $battleRewardMessageOutboxService,
        private readonly ServerMessageBuilder $serverMessageBuilder,
    ) {}

    /**
     * Emit the reward request's unemitted messages in order, broadcasting each level up's XP progression snapshot just before its message.
     *
     * @param CharacterBattleRewardRequest $request
     * @return int
     */
    public function emitPendingMessages(CharacterBattleRewardRequest $request): int
    {
        return $this->battleRewardMessageOutboxService->emitUnemittedMessages(
            $request,
            $this->progressionBroadcaster($request),
        );
    }

    /**
     * Build the callback that broadcasts the XP progression snapshot matching a level up message immediately before that message is emitted.
     *
     * @param CharacterBattleRewardRequest $request
     * @return Closure
     */
    private function progressionBroadcaster(CharacterBattleRewardRequest $request): Closure
    {
        $progressionByMessage = $this->progressionByLevelUpMessage($request);

        return function (CharacterBattleRewardRequestMessage $message) use ($request, $progressionByMessage): void {
            if ($message->step_name !== BattleRewardStepName::XP) {
                return;
            }

            $snapshot = $progressionByMessage[$message->message] ?? null;

            if (is_null($snapshot)) {
                return;
            }

            event(new BattleRewardProgressionUpdated(
                $message->user_id,
                $request->id,
                $snapshot['level'],
                $snapshot['xp'],
                $snapshot['xp_next'],
            ));
        };
    }

    /**
     * Key the request's ordered XP progression snapshots by the exact level up message generated for each snapshot.
     *
     * @param CharacterBattleRewardRequest $request
     * @return array
     */
    private function progressionByLevelUpMessage(CharacterBattleRewardRequest $request): array
    {
        $xpStep = $request->steps()
            ->where('step_name', BattleRewardStepName::XP)
            ->first();

        $progression = $xpStep?->checkpoint_json['progression'] ?? [];

        if ($progression === []) {
            return [];
        }

        return array_combine(
            array_map(
                fn (array $snapshot): string => $this->serverMessageBuilder->buildWithAdditionalInformation(CharacterMessageTypes::LEVEL_UP, $snapshot['level']),
                $progression,
            ),
            $progression,
        );
    }
}
