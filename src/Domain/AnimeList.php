<?php

declare(strict_types=1);

namespace App\Domain;

/** The owner's anime list, kept at MyAnimeList: what it says now is asked each time. */
interface AnimeList
{
    /** The entry of an anime; null when it is not on the list. */
    public function entry(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable|null;

    /**
     * Puts an anime on the list as planned. One that is on it already gets that status in place of its own:
     * ask for its entry first.
     */
    public function plan(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable;
}
