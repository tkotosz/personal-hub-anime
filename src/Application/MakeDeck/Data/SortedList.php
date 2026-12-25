<?php

declare(strict_types=1);

namespace App\Application\MakeDeck\Data;

use App\Domain\AnimeId;
use App\Domain\NewDeck;
use App\Domain\SeasonAnime;
use Tkotosz\NoThrow\NoThrow;

/** The list a deck was asked for, sorted by what the owner decided about its anime before. */
final readonly class SortedList
{
    /**
     * @param list<SeasonAnime> $toDecide
     * @param list<SeasonAnime> $listed on the owner's list already, with any status
     * @param list<SeasonAnime> $passed
     * @param list<AnimeId> $unknown MyAnimeList has no anime of these numbers
     */
    #[NoThrow]
    public function __construct(
        public NewDeck $wanted,
        public array $toDecide,
        public array $listed,
        public array $passed,
        public array $unknown,
    ) {
    }
}
