<?php

namespace App\Game\Info\WhosPlaying\Services;

use App\Flare\Models\UserLoginDuration;
use App\Game\Info\WhosPlaying\Contracts\OnlineCharacterIdsQuery;
use App\Game\Info\WhosPlaying\Contracts\OnlineCharactersQuery;
use App\Game\Info\WhosPlaying\Contracts\OnlineMapPlayersQuery;
use App\Game\Info\WhosPlaying\Values\OnlineCharacterRow;
use App\Game\Info\WhosPlaying\Values\OnlineMapPlayer;
use App\Game\Info\WhosPlaying\Values\OnlineMapPlayersPage;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPresence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class OnlineCharactersService implements OnlineCharacterIdsQuery, OnlineCharactersQuery, OnlineMapPlayersQuery
{
    /**
     * Paginate the characters online right now, or the characters ranked by time played over the period.
     *
     * @param WhosPlayingPeriod $period
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function paginate(WhosPlayingPeriod $period, int $perPage, int $page): LengthAwarePaginator
    {
        $query = $period->isNow() ? $this->onlinePageQuery() : $this->playedQuery($period);

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Count the characters with an open session and a heartbeat within the session lifetime.
     *
     * @return int
     */
    public function countOnline(): int
    {
        return $this->latestOpenSessionsQuery()->count();
    }

    /**
     * Count the characters online right now on each map, keyed by the game map id.
     *
     * @return array
     */
    public function countOnlineByMap(): array
    {
        return $this->onlineOnMapsQuery()
            ->selectRaw('maps.game_map_id, COUNT(*) as total')
            ->groupBy('maps.game_map_id')
            ->pluck('total', 'game_map_id')
            ->all();
    }

    /**
     * Return every character online right now from its latest open session, the most recent login first.
     *
     * @return array
     */
    public function characters(): array
    {
        return $this->latestOpenSessionsQuery()
            ->with(['user.character.map.gameMap'])
            ->orderByDesc('user_login_durations.logged_in_at')
            ->orderByDesc('user_login_durations.id')
            ->get()
            ->map(fn (UserLoginDuration $login): OnlineCharacterRow => $this->toRow($login))
            ->all();
    }

    /**
     * Return the id of every character online right now from its latest open session.
     *
     * @return array
     */
    public function characterIds(): array
    {
        return $this->onlineCharactersJoinQuery()->pluck('characters.id')->all();
    }

    /**
     * Return one page of the characters online on a game map other than the excluded one, filtered by name when a search text is given, with the total of every match.
     *
     * @param int $gameMapId
     * @param int $excludedCharacterId
     * @param string|null $search
     * @param int $page
     * @param int $perPage
     * @return OnlineMapPlayersPage
     */
    public function players(int $gameMapId, int $excludedCharacterId, ?string $search = null, int $page = 1, int $perPage = 10): OnlineMapPlayersPage
    {
        $idleBefore = WhosPlayingPresence::idleBefore();
        $logins = $this->onlineMapPlayersQuery($gameMapId, $excludedCharacterId, $idleBefore)
            ->when(filled($search), fn (Builder $query) => $query->where('characters.name', 'like', $this->nameContainsPattern($search)))
            ->paginate($perPage, ['*'], 'page', $page);

        return new OnlineMapPlayersPage(
            $logins->getCollection()->map(fn (UserLoginDuration $login): OnlineMapPlayer => $this->toPlayer($login, $idleBefore))->all(),
            $logins->total(),
        );
    }

    /**
     * Build the LIKE pattern that matches names containing the search text, with backslash, percent and underscore taken literally.
     *
     * @param string $search
     * @return string
     */
    private function nameContainsPattern(string $search): string
    {
        return '%'.addcslashes($search, '\\%_').'%';
    }

    /**
     * Build the query for the online sessions of the characters on a game map other than the excluded one, active before idle, then highest level first and by name.
     *
     * @param int $gameMapId
     * @param int $excludedCharacterId
     * @param Carbon $idleBefore
     * @return Builder
     */
    private function onlineMapPlayersQuery(int $gameMapId, int $excludedCharacterId, Carbon $idleBefore): Builder
    {
        return $this->onlineOnMapsQuery()
            ->orderByRaw('user_login_durations.last_activity < ?', [$idleBefore])
            ->orderByDesc('characters.level')
            ->orderBy('characters.name')
            ->orderBy('user_login_durations.id')
            ->where('maps.game_map_id', $gameMapId)
            ->where('characters.id', '!=', $excludedCharacterId)
            ->select([
                'characters.name',
                'characters.level',
                'maps.character_position_x as x',
                'maps.character_position_y as y',
                'user_login_durations.last_activity',
            ]);
    }

    /**
     * Build the query for the online sessions joined to their character and map.
     *
     * @return Builder
     */
    private function onlineOnMapsQuery(): Builder
    {
        return $this->onlineCharactersJoinQuery()
            ->join('maps', 'maps.character_id', '=', 'characters.id');
    }

    /**
     * Build the query for the online sessions joined to their character.
     *
     * @return Builder
     */
    private function onlineCharactersJoinQuery(): Builder
    {
        return UserLoginDuration::query()
            ->whereIn('user_login_durations.id', $this->latestOpenSessionIdsQuery())
            ->join('characters', 'characters.user_id', '=', 'user_login_durations.user_id');
    }

    /**
     * Turn an open session into the row describing the character who is online.
     *
     * @param UserLoginDuration $login
     * @return OnlineCharacterRow
     */
    private function toRow(UserLoginDuration $login): OnlineCharacterRow
    {
        $character = $login->user->character;

        return new OnlineCharacterRow(
            $login->user->email,
            $character->name,
            $character->level,
            $character->map?->gameMap?->name,
            $login->logged_in_at->toImmutable(),
            $login->last_activity->toImmutable(),
            $login->last_heart_beat->toImmutable(),
        );
    }

    /**
     * Turn an online session row into the public map player, idle when the last activity is older than the idle threshold.
     *
     * @param UserLoginDuration $login
     * @param Carbon $idleBefore
     * @return OnlineMapPlayer
     */
    private function toPlayer(UserLoginDuration $login, Carbon $idleBefore): OnlineMapPlayer
    {
        return new OnlineMapPlayer(
            $login->name,
            $login->level,
            $login->x,
            $login->y,
            $login->last_activity->lt($idleBefore),
        );
    }

    /**
     * Build the query for the characters online right now, with their map, earliest login first.
     *
     * @return Builder
     */
    private function onlinePageQuery(): Builder
    {
        return $this->latestOpenSessionsQuery()
            ->with(['user.character.map.gameMap', 'user.character.currentAutomations'])
            ->orderBy('logged_in_at')
            ->orderBy('id');
    }

    /**
     * Build the query for the latest open session of each character online right now.
     *
     * @return Builder
     */
    private function latestOpenSessionsQuery(): Builder
    {
        return UserLoginDuration::query()
            ->whereIn('user_login_durations.id', $this->latestOpenSessionIdsQuery())
            ->whereHas('user.character');
    }

    /**
     * Build the query for the id of each user's latest session that is open and has a heartbeat within the session lifetime.
     *
     * @return Builder
     */
    private function latestOpenSessionIdsQuery(): Builder
    {
        return UserLoginDuration::query()
            ->whereNull('duration_in_seconds')
            ->whereNull('logged_out_at')
            ->where('last_heart_beat', '>=', now()->subMinutes(config('session.lifetime')))
            ->selectRaw('MAX(user_login_durations.id)')
            ->groupBy('user_login_durations.user_id');
    }

    /**
     * Build the query for the time each character played over the period, most time first.
     *
     * @param WhosPlayingPeriod $period
     * @return Builder
     */
    private function playedQuery(WhosPlayingPeriod $period): Builder
    {
        return UserLoginDuration::with(['user.character.map.gameMap'])
            ->selectRaw('user_id, SUM(duration_in_seconds) as total_duration, MAX(last_activity) as last_activity')
            ->withCasts(['total_duration' => 'integer'])
            ->where('duration_in_seconds', '>', 0)
            ->where('logged_in_at', '>=', now()->subDays($period->value))
            ->whereHas('user.character')
            ->groupBy('user_id')
            ->orderByDesc('total_duration')
            ->orderBy('user_id');
    }
}
