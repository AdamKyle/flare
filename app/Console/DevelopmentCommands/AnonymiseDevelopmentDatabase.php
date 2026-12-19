<?php

namespace App\Console\DevelopmentCommands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AnonymiseDevelopmentDatabase extends Command
{
    protected $signature = 'anonymise:development-database';

    protected $description = 'Replaces the email of every user not on the keep-list in a local copy of the database.';

    /**
     * Replace the email of every user not on the keep-list, once the install is local and every keep-list address belongs to a user.
     *
     * @return int
     */
    public function handle(): int
    {
        if (config('app.env') !== 'local') {
            $this->error('Refused: APP_ENV is not local.');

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

        $this->line('users: '.$this->anonymiseEmails($keptUserIds).' emails changed.');

        return self::SUCCESS;
    }

    /**
     * Set every user's email outside the keep-list to player<id>@anonymised.invalid in id ranges of 5,000 and return how many rows changed.
     *
     * @param array $keptUserIds
     * @return int
     */
    private function anonymiseEmails(array $keptUserIds): int
    {
        $highestId = DB::table('users')->max('id') ?? 0;
        $changed = 0;

        for ($rangeStart = 1; $rangeStart <= $highestId; $rangeStart += 5000) {
            $changed += DB::table('users')
                ->whereBetween('id', [$rangeStart, $rangeStart + 4999])
                ->whereNotIn('id', $keptUserIds)
                ->update(['email' => DB::raw("CONCAT('player', id, '@anonymised.invalid')")]);
        }

        return $changed;
    }
}
