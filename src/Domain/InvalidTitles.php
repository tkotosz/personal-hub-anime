<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Titles that can't be searched for; `$reason` says why. */
final readonly class InvalidTitles implements DomainError
{
    #[NoThrow]
    public function __construct(public string $reason)
    {
    }
}
