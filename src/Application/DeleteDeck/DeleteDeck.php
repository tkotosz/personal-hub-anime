<?php

declare(strict_types=1);

namespace App\Application\DeleteDeck;

use App\Application\ChosenDeck;
use App\Application\DeleteDeck\Component\RemoveDeck;
use App\Application\FindDeck;
use App\Domain\AnimeDeck;
use App\Domain\NoSuchDeck;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a deck taken away; what was decided with it stays decided. */
final readonly class DeleteDeck
{
    /** @return Pipeline<ChosenDeck, AnimeDeck, NoSuchDeck|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ChosenDeck::class, 'Delete deck')
            ->pipe(FindDeck::class)
            ->pipe(RemoveDeck::class);
    }
}
