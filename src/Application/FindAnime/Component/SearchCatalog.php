<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Component;

use App\Application\FindAnime\Data\CheckedTitles;
use App\Application\FindAnime\Data\FoundAnime;
use App\Application\FindAnime\Data\TitleFound;
use App\Domain\AccountNotReady;
use App\Domain\AnimeCatalog;
use App\Domain\AnimeTitle;
use App\Domain\ListUnavailable;

final readonly class SearchCatalog
{
    public function __construct(private AnimeCatalog $catalog)
    {
    }

    public function __invoke(CheckedTitles $checked): FoundAnime|AccountNotReady|ListUnavailable
    {
        $found = $this->catalog->titled($checked->titles);

        return is_array($found)
            ? new FoundAnime(array_map(
                static fn (AnimeTitle $title, array $anime): TitleFound => new TitleFound($title, $anime),
                $checked->titles,
                $found,
            ))
            : $found;
    }
}
