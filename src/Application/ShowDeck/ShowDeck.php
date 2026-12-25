<?php

declare(strict_types=1);

namespace App\Application\ShowDeck;

use App\Application\ChosenDeck;
use App\Application\FindDeck;
use App\Application\ShowDeck\Component\DealDeck;
use App\Application\ShowDeck\Data\DealtDeck;
use App\Domain\AccountNotReady;
use App\Domain\ListUnavailable;
use App\Domain\NoSuchDeck;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the anime of a deck the owner has not decided about yet. */
final readonly class ShowDeck
{
    /** @return Pipeline<ChosenDeck, DealtDeck, NoSuchDeck|AccountNotReady|ListUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenDeck::class, 'Show deck')
            ->pipe(FindDeck::class)
            ->pipe(DealDeck::class);
    }
}
