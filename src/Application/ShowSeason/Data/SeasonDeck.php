<?php

declare(strict_types=1);

namespace App\Application\ShowSeason\Data;

use App\Domain\Season;
use App\Domain\SeasonAnime;
use Tkotosz\NoThrow\NoThrow;

/** What is left to decide of a season, and what the owner passed on. */
final readonly class SeasonDeck
{
    /**
     * @param list<SeasonAnime> $toDecide the most popular first
     * @param list<SeasonAnime> $passed the last one passed on first
     */
    #[NoThrow]
    public function __construct(public Season $season, public array $toDecide, public array $passed)
    {
    }
}
