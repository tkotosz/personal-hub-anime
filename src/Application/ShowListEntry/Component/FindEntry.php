<?php

declare(strict_types=1);

namespace App\Application\ShowListEntry\Component;

use App\Application\ShowListEntry\Data\Found;
use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\AnimeList;
use App\Domain\ListEntry;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;

final readonly class FindEntry
{
    public function __construct(private AnimeList $list)
    {
    }

    public function __invoke(AnimeId $anime): Found|NoSuchAnime|AccountNotReady|ListUnavailable
    {
        $entry = $this->list->entry($anime);

        return $entry === null || $entry instanceof ListEntry ? new Found($entry) : $entry;
    }
}
