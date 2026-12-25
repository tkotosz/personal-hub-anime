<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** MyAnimeList has no anime of this number. */
final readonly class NoSuchAnime implements DomainError
{
}
