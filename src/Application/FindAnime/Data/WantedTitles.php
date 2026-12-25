<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Data;

use Tkotosz\NoThrow\NoThrow;

/** The command: titles as they were given. */
final readonly class WantedTitles
{
    /** @param list<string> $titles */
    #[NoThrow]
    public function __construct(public array $titles)
    {
    }
}
