<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\AccountNotReady;
use App\Domain\AnimeCatalog;
use App\Domain\AnimeId;
use App\Domain\AnimeTitle;
use App\Domain\ListUnavailable;
use App\Domain\SeasonAnime;

/** The anime there are, in memory, for the application tests: a title finds those that have it in theirs. */
final class InMemoryAnimeCatalog implements AnimeCatalog
{
    /** @var array<int, SeasonAnime> by number */
    private array $anime = [];

    public function __construct(private readonly InMemoryAnimeList $list)
    {
    }

    public function know(SeasonAnime $anime): void
    {
        $this->anime[(int) $anime->id->asString()] = $anime;
    }

    public function titled(array $titles): array|AccountNotReady|ListUnavailable
    {
        return $this->list->problem ?? array_map(
            fn (AnimeTitle $title): array => array_values(array_filter(
                $this->anime,
                static fn (SeasonAnime $one): bool => mb_stripos($one->title, $title->asString()) !== false,
            )),
            $titles,
        );
    }

    public function numbered(array $ids): array|AccountNotReady|ListUnavailable
    {
        return $this->list->problem ?? array_values(array_filter(array_map(
            fn (AnimeId $id): ?SeasonAnime => $this->anime[(int) $id->asString()] ?? null,
            $ids,
        )));
    }
}
