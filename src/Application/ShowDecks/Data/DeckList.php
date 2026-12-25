<?php

declare(strict_types=1);

namespace App\Application\ShowDecks\Data;

use App\Domain\AnimeDeck;
use Tkotosz\NoThrow\NoThrow;

final readonly class DeckList
{
    /** @param list<AnimeDeck> $decks the newest first */
    #[NoThrow]
    public function __construct(public array $decks)
    {
    }
}
