<?php

namespace App\Console\AfterDeployment;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AnonymiseDevelopmentDatabase extends Command
{
    protected $signature = 'anonymise:development-database';

    protected $description = 'Replaces real player details in a local copy of the database and empties the history tables.';

    /**
     * Anonymise the local database, empty its history tables and flush the cache once the install is local, mail goes to a local catcher and the keep-list is set.
     *
     * @return int
     */
    public function handle(): int
    {
        if (config('app.env') !== 'local') {
            $this->error('Refused: APP_ENV is not local.');

            return self::FAILURE;
        }

        if (! $this->mailGoesToLocalCatcher()) {
            $this->error('Refused: mail must use smtp on 127.0.0.1 or localhost, port 1025.');

            return self::FAILURE;
        }

        $keptEmails = config('app.anonymise_keep_emails');

        if (empty($keptEmails)) {
            $this->error('Refused: ANONYMISE_KEEP_EMAILS is empty.');

            return self::FAILURE;
        }

        $keptUserIds = DB::table('users')->whereIn('email', $keptEmails)->pluck('id')->all();

        if (count($keptUserIds) !== count($keptEmails)) {
            $this->error('Refused: not every ANONYMISE_KEEP_EMAILS address belongs to a user.');

            return self::FAILURE;
        }

        $keptCharacterIds = DB::table('characters')->whereIn('user_id', $keptUserIds)->pluck('id')->all();

        $this->anonymiseUsers($keptUserIds);
        $this->anonymiseCharacters($keptUserIds);
        $this->anonymiseKingdoms($keptCharacterIds);
        $this->anonymiseInventorySets();
        $this->emptyHistoryTables();

        Cache::flush();

        $this->line('Cache flushed.');

        return self::SUCCESS;
    }

    /**
     * Check that mail is sent to a local catcher, so no real address receives mail.
     *
     * @return bool
     */
    private function mailGoesToLocalCatcher(): bool
    {
        return config('mail.driver') === 'smtp'
            && in_array(config('mail.host'), ['127.0.0.1', 'localhost'], true)
            && config('mail.port') === '1025';
    }

    /**
     * Replace the email, password and personal fields of every user not on the keep-list.
     *
     * @param array $keptUserIds
     * @return void
     */
    private function anonymiseUsers(array $keptUserIds): void
    {
        $updated = $this->updateInIdRanges('users', [
            'email' => DB::raw("CONCAT('player', id, '@anonymised.invalid')"),
            'password' => Hash::make(Str::random(40)),
            'remember_token' => null,
            'banned_reason' => null,
            'un_ban_request' => null,
            'ip_address' => '0.0.0.0',
        ], fn ($query) => $query->whereNotIn('id', $keptUserIds));

        $this->line('users: '.$updated.' anonymised.');
    }

    /**
     * Rename every character not owned by a kept user, in two passes so no new name collides with an old one.
     *
     * @param array $keptUserIds
     * @return void
     */
    private function anonymiseCharacters(array $keptUserIds): void
    {
        $notKept = fn ($query) => $query->whereNotIn('user_id', $keptUserIds)->orWhereNull('user_id');

        $this->updateInIdRanges('characters', ['name' => DB::raw("CONCAT('anon_', id)")], $notKept);

        $updated = $this->updateInIdRanges('characters', ['name' => DB::raw("CONCAT('Player', id)")], $notKept);

        $this->line('characters: '.$updated.' renamed.');
    }

    /**
     * Rename every kingdom not owned by a kept character, including kingdoms with no owner.
     *
     * @param array $keptCharacterIds
     * @return void
     */
    private function anonymiseKingdoms(array $keptCharacterIds): void
    {
        $updated = $this->updateInIdRanges('kingdoms', [
            'name' => DB::raw("CONCAT('Kingdom', id)"),
        ], fn ($query) => $query->whereNotIn('character_id', $keptCharacterIds)->orWhereNull('character_id'));

        $this->line('kingdoms: '.$updated.' renamed.');
    }

    /**
     * Clear the player-chosen names of every inventory set.
     *
     * @return void
     */
    private function anonymiseInventorySets(): void
    {
        $updated = $this->updateInIdRanges('inventory_sets', ['name' => null], fn ($query) => $query);

        $this->line('inventory_sets: '.$updated.' names cleared.');
    }

    /**
     * Empty the tables that hold messages, sessions, logs and other player history.
     *
     * @return void
     */
    private function emptyHistoryTables(): void
    {
        $historyTables = [
            'sessions',
            'password_resets',
            'audits',
            'messages',
            'suggestion_and_bugs',
            'failed_jobs',
            'tops_monthly_snapshots',
            'kingdom_logs',
            'capital_city_building_queues',
            'capital_city_unit_queues',
            'character_battle_reward_request_messages',
            'user_site_access_statistics',
        ];

        foreach ($historyTables as $historyTable) {
            $rowCount = DB::table($historyTable)->count();

            DB::table($historyTable)->truncate();

            $this->line($historyTable.': '.$rowCount.' rows emptied.');
        }

        $occurrenceCount = DB::table('monitored_system_error_occurrences')->delete();
        $reportCount = DB::table('monitored_system_error_reports')->delete();

        $this->line('monitored_system_error_occurrences: '.$occurrenceCount.' rows emptied.');
        $this->line('monitored_system_error_reports: '.$reportCount.' rows emptied.');
    }

    /**
     * Update the matching rows of a table in id ranges of 5,000 and return how many rows changed.
     *
     * @param string $table
     * @param array $values
     * @param Closure $scope
     * @return int
     */
    private function updateInIdRanges(string $table, array $values, Closure $scope): int
    {
        $highestId = DB::table($table)->max('id') ?? 0;
        $updated = 0;

        for ($rangeStart = 1; $rangeStart <= $highestId; $rangeStart += 5000) {
            $updated += DB::table($table)
                ->whereBetween('id', [$rangeStart, $rangeStart + 4999])
                ->where($scope)
                ->update($values);
        }

        return $updated;
    }
}
