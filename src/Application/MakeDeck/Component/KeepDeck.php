<?php

declare(strict_types=1);

namespace App\Application\MakeDeck\Component;

use App\Application\MakeDeck\Data\DeckMade;
use App\Application\MakeDeck\Data\SortedList;
use App\Domain\AnimeDecks;
use App\Domain\AnimeId;
use App\Domain\SeasonAnime;

/** Only what is left to decide is kept; nothing left is no deck. */
final readonly class KeepDeck
{
    public function __construct(private AnimeDecks $decks)
    {
    }

    public function __invoke(SortedList $list): DeckMade
    {
        $anime = array_map(static fn (SeasonAnime $one): AnimeId => $one->id, $list->toDecide);

        return new DeckMade($anime === [] ? null : $this->decks->add($list->wanted->withOnly($anime)), $list);
    }
}
