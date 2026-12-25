<?php

declare(strict_types=1);

namespace App\Application\ShowListEntry\Data;

use App\Domain\ListEntry;
use Tkotosz\NoThrow\NoThrow;

/** The anime's entry, or null: it is not on the list. */
final readonly class Found
{
    #[NoThrow]
    public function __construct(public ?ListEntry $entry)
    {
    }
}
