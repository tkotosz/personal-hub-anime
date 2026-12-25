<?php

declare(strict_types=1);

namespace App\Application\DeleteDeck\Component;

use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;

final readonly class RemoveDeck
{
    public function __construct(private AnimeDecks $decks)
    {
    }

    public function __invoke(AnimeDeck $deck): AnimeDeck
    {
        $this->decks->remove($deck);

        return $deck;
    }
}
