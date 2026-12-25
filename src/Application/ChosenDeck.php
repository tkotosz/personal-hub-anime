<?php

declare(strict_types=1);

namespace App\Application;

use Tkotosz\NoThrow\NoThrow;

/** The command of the use cases about one deck: its ID as it was given. */
final readonly class ChosenDeck
{
    #[NoThrow]
    public function __construct(public string $id)
    {
    }
}
