<?php

declare(strict_types=1);

namespace App\Domain;

/** Where an anime is on the owner's list, in MyAnimeList's words. */
enum ListStatus: string
{
    case Watching = 'watching';
    case Completed = 'completed';
    case OnHold = 'on_hold';
    case Dropped = 'dropped';
    case PlanToWatch = 'plan_to_watch';
}
