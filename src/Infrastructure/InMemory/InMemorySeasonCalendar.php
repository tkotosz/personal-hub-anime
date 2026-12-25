<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use App\Domain\Season;
use App\Domain\SeasonAnime;
use App\Domain\SeasonCalendar;

/** The seasons in memory, for the application tests: they say which anime each has. */
final class InMemorySeasonCalendar implements SeasonCalendar
{
    /** @var list<array{Season, SeasonAnime}> */
    private array $anime = [];

    public function __construct(private readonly InMemoryAnimeList $list)
    {
    }

    public function know(Season $season, SeasonAnime $anime): void
    {
        $this->anime[] = [$season, $anime];
    }

    public function in(Season $season): array|AccountNotReady|ListUnavailable
    {
        return $this->list->problem ?? array_values(array_map(
            static fn (array $known): SeasonAnime => $known[1],
            array_filter($this->anime, static fn (array $known): bool => $known[0]->equals($season)),
        ));
    }
}
