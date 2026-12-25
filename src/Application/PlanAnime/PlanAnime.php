<?php

declare(strict_types=1);

namespace App\Application\PlanAnime;

use App\Application\CheckAnime;
use App\Application\ChosenAnime;
use App\Application\PlanAnime\Component\AddUnlessListed;
use App\Application\PlanAnime\Component\TellDecks;
use App\Application\PlanAnime\Data\Planned;
use App\Domain\AccountNotReady;
use App\Domain\InvalidAnimeId;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchAnime;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: an anime put on the owner's list as planned, unless it is there already. */
final readonly class PlanAnime
{
    // phpcs:ignore Generic.Files.LineLength
    /** @return Pipeline<ChosenAnime, Planned, InvalidAnimeId|NoSuchAnime|AccountNotReady|ListUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenAnime::class, 'Plan anime')
            ->pipe(CheckAnime::class)
            ->pipe(AddUnlessListed::class)
            ->pipe(TellDecks::class);
    }
}
