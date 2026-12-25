<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** MyAnimeList gave no usable answer this time: `$reason` says what happened. Trying again later may help. */
final readonly class ListUnavailable implements DomainError
{
    #[NoThrow]
    public function __construct(public string $reason)
    {
    }
}
