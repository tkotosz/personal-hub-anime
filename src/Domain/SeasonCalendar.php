<?php

declare(strict_types=1);

namespace App\Domain;

/** The anime of each season, with what the owner's list says of them, asked at MyAnimeList each time. */
interface SeasonCalendar
{
    /** @return list<SeasonAnime>|AccountNotReady|ListUnavailable in no particular order */
    public function in(Season $season): array|AccountNotReady|ListUnavailable;
}
