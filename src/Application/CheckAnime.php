<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\AnimeId;
use App\Domain\InvalidAnimeId;
use Tkotosz\NoThrow\NoThrow;

/** The number checked: the first step of the use cases about one anime. */
final readonly class CheckAnime
{
    #[NoThrow]
    public function __invoke(ChosenAnime $command): AnimeId|InvalidAnimeId
    {
        return AnimeId::from($command->malId);
    }
}
