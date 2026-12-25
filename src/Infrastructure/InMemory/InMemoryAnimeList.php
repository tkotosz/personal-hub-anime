<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\AnimeList;
use App\Domain\ListEntry;
use App\Domain\ListStatus;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;

/** The owner's list in memory, for the application tests: they say which anime exist and what goes wrong. */
final class InMemoryAnimeList implements AnimeList
{
    /** @var array<string, ListStatus|null> the anime MyAnimeList knows, by number; null: not on the list */
    private array $known = [];

    /** what every question is answered with, while something is wrong */
    public AccountNotReady|ListUnavailable|null $problem = null;

    public function know(AnimeId $anime, ?ListStatus $status = null): void
    {
        $this->known[$anime->asString()] = $status;
    }

    public function entry(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable|null
    {
        if ($this->problem !== null) {
            return $this->problem;
        }
        if (!array_key_exists($anime->asString(), $this->known)) {
            return new NoSuchAnime();
        }
        $status = $this->known[$anime->asString()];

        return $status === null ? null : new ListEntry($anime, $status);
    }

    public function plan(AnimeId $anime): ListEntry|NoSuchAnime|AccountNotReady|ListUnavailable
    {
        if ($this->problem !== null) {
            return $this->problem;
        }
        if (!array_key_exists($anime->asString(), $this->known)) {
            return new NoSuchAnime();
        }
        $this->known[$anime->asString()] = ListStatus::PlanToWatch;

        return new ListEntry($anime, ListStatus::PlanToWatch);
    }
}
