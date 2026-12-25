<?php

declare(strict_types=1);

namespace App\Application\ShowSeason\Component;

use App\Application\ShowSeason\Data\SeasonDeck;
use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use App\Domain\PassedAnime;
use App\Domain\Season;
use App\Domain\SeasonAnime;
use App\Domain\SeasonCalendar;

/** The season's anime without those the owner decided about: on the list with any status, or passed on. */
final readonly class DealSeason
{
    public function __construct(private SeasonCalendar $calendar, private PassedAnime $passed)
    {
    }

    public function __invoke(Season $season): SeasonDeck|AccountNotReady|ListUnavailable
    {
        $anime = $this->calendar->in($season);
        if (!is_array($anime)) {
            return $anime;
        }
        $open = [];
        foreach ($anime as $one) {
            if (!$one->isListed && !$one->isClip() && !$one->goesOnFromBefore($season)) {
                $open[$one->id->asString()] = $one;
            }
        }
        $passed = [];
        foreach ($this->passed->all() as $id) {
            $one = $open[$id->asString()] ?? null;
            if ($one !== null) {
                $passed[] = $one;
                unset($open[$id->asString()]);
            }
        }
        usort($open, static fn (SeasonAnime $a, SeasonAnime $b): int => $b->members <=> $a->members);

        return new SeasonDeck($season, $open, $passed);
    }
}
