<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\AnimeDeck;
use App\Domain\AnimeDecks;
use App\Domain\NoSuchDeck;

/** The first step of the use cases about one deck. */
final readonly class FindDeck
{
    public function __construct(private AnimeDecks $decks)
    {
    }

    public function __invoke(ChosenDeck $command): AnimeDeck|NoSuchDeck
    {
        return $this->decks->find($command->id);
    }
}
