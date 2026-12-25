<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** An anime on the owner's list. */
final readonly class ListEntry
{
    #[NoThrow]
    public function __construct(public AnimeId $anime, public ListStatus $status)
    {
    }
}
