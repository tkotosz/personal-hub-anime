<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** There is no deck of this ID (any more). */
final readonly class NoSuchDeck implements DomainError
{
}
