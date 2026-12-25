<?php

declare(strict_types=1);

namespace App\Application\MakeDeck\Component;

use App\Application\MakeDeck\Data\DeckToMake;
use App\Domain\InvalidDeck;
use App\Domain\NewDeck;

final readonly class CheckDeck
{
    public function __invoke(DeckToMake $command): NewDeck|InvalidDeck
    {
        return NewDeck::from($command->name, $command->source, $command->malIds);
    }
}
