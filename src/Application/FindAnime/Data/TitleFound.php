<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Data;

use App\Domain\AnimeTitle;
use App\Domain\SeasonAnime;
use Tkotosz\NoThrow\NoThrow;

/** A title, and what may be meant by it: nothing when MyAnimeList finds none. */
final readonly class TitleFound
{
    /** @param list<SeasonAnime> $anime the likeliest first */
    #[NoThrow]
    public function __construct(public AnimeTitle $title, public array $anime)
    {
    }
}
