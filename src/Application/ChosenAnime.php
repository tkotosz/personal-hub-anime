<?php

declare(strict_types=1);

namespace App\Application;

use Tkotosz\NoThrow\NoThrow;

/** The command of the use cases about one anime: its number at MyAnimeList, as it was given. */
final readonly class ChosenAnime
{
    #[NoThrow]
    public function __construct(public string $malId)
    {
    }
}
