<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** Not a number MyAnimeList could have given an anime. */
final readonly class InvalidAnimeId implements DomainError
{
}
