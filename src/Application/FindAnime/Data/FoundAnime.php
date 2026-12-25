<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Data;

use Tkotosz\NoThrow\NoThrow;

final readonly class FoundAnime
{
    /** @param list<TitleFound> $titles in the order they were given */
    #[NoThrow]
    public function __construct(public array $titles)
    {
    }
}
