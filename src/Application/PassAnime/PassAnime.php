<?php

declare(strict_types=1);

namespace App\Application\PassAnime;

use App\Application\CheckAnime;
use App\Application\ChosenAnime;
use App\Application\PassAnime\Component\KeepPassed;
use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: an anime the owner is not interested in, left out of the decks from now on. */
final readonly class PassAnime
{
    /** @return Pipeline<ChosenAnime, AnimeId, InvalidAnimeId|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenAnime::class, 'Pass anime')
            ->pipe(CheckAnime::class)
            ->pipe(KeepPassed::class);
    }
}
