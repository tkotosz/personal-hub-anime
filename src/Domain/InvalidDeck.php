<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No deck can be made of this: `$field` is what is wrong, `$reason` says how. */
final readonly class InvalidDeck implements DomainError
{
    #[NoThrow]
    public function __construct(public string $field, public string $reason)
    {
    }
}
