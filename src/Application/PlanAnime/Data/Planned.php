<?php

declare(strict_types=1);

namespace App\Application\PlanAnime\Data;

use App\Domain\ListEntry;
use Tkotosz\NoThrow\NoThrow;

/** The anime's entry on the list, and whether it was added now or was there before (then with the status it had). */
final readonly class Planned
{
    #[NoThrow]
    public function __construct(public ListEntry $entry, public bool $added)
    {
    }
}
