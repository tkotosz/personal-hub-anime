<?php

declare(strict_types=1);

namespace App\Domain;

/** In MyAnimeList's words. */
enum SeasonName: string
{
    case Winter = 'winter';
    case Spring = 'spring';
    case Summer = 'summer';
    case Fall = 'fall';
}
