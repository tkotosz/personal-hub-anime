<?php

declare(strict_types=1);

namespace App\Application\MakeDeck;

use App\Application\MakeDeck\Component\CheckDeck;
use App\Application\MakeDeck\Component\KeepDeck;
use App\Application\MakeDeck\Component\SortList;
use App\Application\MakeDeck\Data\DeckMade;
use App\Application\MakeDeck\Data\DeckToMake;
use App\Domain\AccountNotReady;
use App\Domain\InvalidDeck;
use App\Domain\ListUnavailable;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a list of anime from somewhere, made a deck for the owner to decide about. */
final readonly class MakeDeck
{
    /** @return Pipeline<DeckToMake, DeckMade, InvalidDeck|AccountNotReady|ListUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(DeckToMake::class, 'Make deck')
            ->pipe(CheckDeck::class)
            ->pipe(SortList::class)
            ->pipe(KeepDeck::class);
    }
}
