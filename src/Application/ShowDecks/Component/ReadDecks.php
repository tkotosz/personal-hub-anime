<?php

declare(strict_types=1);

namespace App\Application\ShowDecks\Component;

use App\Application\ShowDecks\Data\DeckList;
use App\Application\ShowDecks\Data\OpenDecks;
use App\Domain\AnimeDecks;

final readonly class ReadDecks
{
    public function __construct(private AnimeDecks $decks)
    {
    }

    public function __invoke(OpenDecks $command): DeckList
    {
        return new DeckList($this->decks->open());
    }
}
