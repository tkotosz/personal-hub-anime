<?php

declare(strict_types=1);

namespace App\Application\ShowSeason;

use App\Application\ShowSeason\Component\DealSeason;
use App\Application\ShowSeason\Component\FindSeason;
use App\Application\ShowSeason\Data\ChosenSeason;
use App\Application\ShowSeason\Data\SeasonDeck;
use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the anime of a season the owner has not decided about yet. */
final readonly class ShowSeason
{
    /** @return Pipeline<ChosenSeason, SeasonDeck, AccountNotReady|ListUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenSeason::class, 'Show season')
            ->pipe(FindSeason::class)
            ->pipe(DealSeason::class);
    }
}
