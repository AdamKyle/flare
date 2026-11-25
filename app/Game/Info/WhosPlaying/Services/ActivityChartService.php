<?php

namespace App\Game\Info\WhosPlaying\Services;

use App\Flare\Services\SiteAccessStatisticService;
use App\Game\Info\WhosPlaying\Values\WhosPlayingPeriod;

class ActivityChartService
{
    /**
     * @param SiteAccessStatisticService $siteAccessStatisticService
     */
    public function __construct(private readonly SiteAccessStatisticService $siteAccessStatisticService) {}

    /**
     * Chart the logins and sign-ups over the period against one shared set of labels, by hour for now and by day otherwise.
     *
     * @param WhosPlayingPeriod $period
     * @return array
     */
    public function activity(WhosPlayingPeriod $period): array
    {
        $logins = $this->siteAccessStatisticService
            ->setAttribute('amount_signed_in')
            ->setDaysPast($period->value)
            ->getSignedIn();

        $signUps = $this->siteAccessStatisticService
            ->setAttribute('amount_registered')
            ->setDaysPast($period->value)
            ->getRegistered();

        return [
            'labels' => $logins['labels'],
            'logins' => $logins['data'],
            'sign_ups' => $signUps['data'],
        ];
    }
}
