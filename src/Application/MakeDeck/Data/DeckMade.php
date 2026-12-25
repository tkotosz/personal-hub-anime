<?php

declare(strict_types=1);

namespace App\Application\MakeDeck\Data;

use App\Domain\AnimeDeck;
use Tkotosz\NoThrow\NoThrow;

/** The deck, or null when the list had nothing left to decide; and what became of each anime of the list. */
final readonly class DeckMade
{
    #[NoThrow]
    public function __construct(public ?AnimeDeck $deck, public SortedList $list)
    {
    }
}
