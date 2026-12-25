<?php

declare(strict_types=1);

namespace App\Application\ShowDecks;

use App\Application\ShowDecks\Component\ReadDecks;
use App\Application\ShowDecks\Data\DeckList;
use App\Application\ShowDecks\Data\OpenDecks;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the decks with something left to decide. MyAnimeList is not asked. */
final readonly class ShowDecks
{
    /** @return Pipeline<OpenDecks, DeckList, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(OpenDecks::class, 'Show decks')->pipe(ReadDecks::class);
    }
}
