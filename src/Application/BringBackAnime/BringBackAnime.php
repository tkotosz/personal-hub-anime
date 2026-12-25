<?php

declare(strict_types=1);

namespace App\Application\BringBackAnime;

use App\Application\BringBackAnime\Component\ForgetPassed;
use App\Application\CheckAnime;
use App\Application\ChosenAnime;
use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: an anime passed on before is one to decide about again. */
final readonly class BringBackAnime
{
    /** @return Pipeline<ChosenAnime, AnimeId, InvalidAnimeId|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenAnime::class, 'Bring back anime')
            ->pipe(CheckAnime::class)
            ->pipe(ForgetPassed::class);
    }
}
