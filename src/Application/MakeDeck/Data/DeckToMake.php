<?php

declare(strict_types=1);

namespace App\Application\MakeDeck\Data;

use Tkotosz\NoThrow\NoThrow;

/** The command: the deck as it was asked for. */
final readonly class DeckToMake
{
    /** @param list<string> $malIds */
    #[NoThrow]
    public function __construct(public string $name, public ?string $source, public array $malIds)
    {
    }
}
