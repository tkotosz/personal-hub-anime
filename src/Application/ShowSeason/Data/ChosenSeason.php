<?php

declare(strict_types=1);

namespace App\Application\ShowSeason\Data;

/** The command: which season, seen from today. */
enum ChosenSeason
{
    case This;
    case Next;
}
