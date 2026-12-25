<?php

declare(strict_types=1);

namespace App\Application\ShowListEntry;

use App\Application\CheckAnime;
use App\Application\ChosenAnime;
use App\Application\ShowListEntry\Component\FindEntry;
use App\Application\ShowListEntry\Data\Found;
use App\Domain\AccountNotReady;
use App\Domain\InvalidAnimeId;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: what the owner's list says of an anime now. */
final readonly class ShowListEntry
{
    // phpcs:ignore Generic.Files.LineLength
    /** @return Pipeline<ChosenAnime, Found, InvalidAnimeId|NoSuchAnime|AccountNotReady|ListUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenAnime::class, 'Show list entry')
            ->pipe(CheckAnime::class)
            ->pipe(FindEntry::class);
    }
}
