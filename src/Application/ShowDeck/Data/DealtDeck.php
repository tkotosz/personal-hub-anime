<?php

declare(strict_types=1);

namespace App\Application\ShowDeck\Data;

use App\Domain\AnimeDeck;
use App\Domain\SeasonAnime;
use Tkotosz\NoThrow\NoThrow;

/** What is left to decide of a deck, and which of its anime the owner passed on. */
final readonly class DealtDeck
{
    /**
     * @param list<SeasonAnime> $toDecide in the list's order
     * @param list<SeasonAnime> $passed the last one passed on first
     */
    #[NoThrow]
    public function __construct(public AnimeDeck $deck, public array $toDecide, public array $passed)
    {
    }
}
