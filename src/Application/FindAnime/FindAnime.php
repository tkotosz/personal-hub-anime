<?php

declare(strict_types=1);

namespace App\Application\FindAnime;

use App\Application\FindAnime\Component\CheckTitles;
use App\Application\FindAnime\Component\SearchCatalog;
use App\Application\FindAnime\Data\FoundAnime;
use App\Application\FindAnime\Data\WantedTitles;
use App\Domain\AccountNotReady;
use App\Domain\InvalidTitles;
use App\Domain\ListUnavailable;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: which anime are meant by some titles, to make a deck of them. */
final readonly class FindAnime
{
    /** @return Pipeline<WantedTitles, FoundAnime, InvalidTitles|AccountNotReady|ListUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(WantedTitles::class, 'Find anime')
            ->pipe(CheckTitles::class)
            ->pipe(SearchCatalog::class);
    }
}
