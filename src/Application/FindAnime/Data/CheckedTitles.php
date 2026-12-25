<?php

declare(strict_types=1);

namespace App\Application\FindAnime\Data;

use App\Domain\AnimeTitle;
use Tkotosz\NoThrow\NoThrow;

final readonly class CheckedTitles
{
    /** @param list<AnimeTitle> $titles */
    #[NoThrow]
    public function __construct(public array $titles)
    {
    }
}
