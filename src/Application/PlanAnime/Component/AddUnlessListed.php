<?php

declare(strict_types=1);

namespace App\Application\PlanAnime\Component;

use App\Application\PlanAnime\Data\Planned;
use App\Domain\AccountNotReady;
use App\Domain\AnimeId;
use App\Domain\AnimeList;
use App\Domain\ListEntry;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;

/**
 * The list asked first: planning an anime that is on it would replace its status, so a finished one
 * would become planned again.
 */
final readonly class AddUnlessListed
{
    public function __construct(private AnimeList $list)
    {
    }

    public function __invoke(AnimeId $anime): Planned|NoSuchAnime|AccountNotReady|ListUnavailable
    {
        $before = $this->list->entry($anime);
        if ($before !== null) {
            return $before instanceof ListEntry ? new Planned($before, false) : $before;
        }
        $added = $this->list->plan($anime);

        return $added instanceof ListEntry ? new Planned($added, true) : $added;
    }
}
